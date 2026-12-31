<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Guide;

use CommerceMigration\Data\Guide\StepState;
use CommerceMigration\Exception\ProbeException;
use CommerceMigration\Service\Stage\StageStore;

/**
 * What is really done. The record says a step passed; the probe says whether that is still there.
 */
class StateService
{
    public const DONE = 'done';
    public const TODO = 'to do';
    public const CHANGED = 'changed';
    public const FAILED = 'failed';
    public const UNKNOWN = 'unknown';

    private StageStore $stageStore;

    private GuideStore $guideStore;

    private ProbeInterface $probe;

    public function __construct(StageStore $stageStore, GuideStore $guideStore, ProbeInterface $probe)
    {
        $this->stageStore = $stageStore;
        $this->guideStore = $guideStore;
        $this->probe = $probe;
    }

    /**
     * @return StepState[] Every step in order. After one that is not done, nothing counts as done.
     */
    public function execute(array $settings, string $runDir): array
    {
        $stages = $this->stageStore->read($runDir . '/status.yaml');
        $states = [];
        $broken = false;
        foreach (Steps::TITLES as $step => $title) {
            $state = (new StepState())->setKey($step)->setTitle($title)->setState(self::TODO);
            $states[] = $state;
            if ($broken) {
                continue;
            }

            $this->judge($state, $stages, $settings, $runDir);
            $broken = $state->getState() !== self::DONE;
        }

        return $states;
    }

    /**
     * Sets a step's pass aside, so that running it again runs its checks and does not answer "already done".
     */
    public function reopen(string $runDir, string $step): void
    {
        $stage = Steps::STAGES[$step] ?? '';
        if ($stage === '') {
            return;
        }

        $file = $runDir . '/status.yaml';
        $record = $this->stageStore->read($file)[$stage] ?? [];
        $this->stageStore->record($file, $stage, StageStore::FAILED, (string) ($record['database'] ?? ''));
    }

    private function judge(StepState $state, array $stages, array $settings, string $runDir): void
    {
        $step = $state->getKey();
        $last = $this->guideStore->last($runDir, $step);
        if (!$this->isRecorded($step, $stages, $last)) {
            if (($last['result'] ?? '') === GuideStore::FAILED) {
                $state->setState(self::FAILED)->setNote('the last run did not pass');
            }

            return;
        }

        $later = Steps::JUDGED_BY[$step] ?? '';
        if ($later !== '' && $this->isRecorded($later, $stages, $this->guideStore->last($runDir, $later))) {
            $state->setState(self::DONE);

            return;
        }

        $this->compare($state, $last, $settings, $runDir);
    }

    private function compare(StepState $state, ?array $last, array $settings, string $runDir): void
    {
        $step = $state->getKey();
        try {
            $now = $this->probe->look($step, $settings, $runDir);
        } catch (ProbeException $exception) {
            $state->setState(self::UNKNOWN)->setNote($exception->getMessage());

            return;
        }

        $before = $last['seen'] ?? null;
        if ($before === null) {
            $this->guideStore->add($runDir, ['step' => $step, 'result' => GuideStore::SEEN, 'seen' => $now]);
            $state->setState(self::DONE)->setNote('looked at for the first time');

            return;
        }

        $differs = array_keys(array_diff_assoc($before, $now) + array_diff_assoc($now, $before));
        if ($differs === []) {
            $state->setState(self::DONE);

            return;
        }

        $state->setState(self::CHANGED)->setNote('changed since it passed: ' . implode(', ', $differs));
    }

    private function isRecorded(string $step, array $stages, ?array $last): bool
    {
        $stage = Steps::STAGES[$step] ?? '';
        if ($stage !== '') {
            return ($stages[$stage]['state'] ?? '') === StageStore::DONE;
        }

        return in_array($last['result'] ?? '', [GuideStore::PASSED, GuideStore::SEEN], true);
    }
}
