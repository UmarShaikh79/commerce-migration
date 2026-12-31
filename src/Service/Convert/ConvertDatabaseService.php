<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert;

use CommerceMigration\Data\Handover\Note;
use CommerceMigration\Service\Handover\BlockerQuestions;
use CommerceMigration\Service\Handover\HandoverStore;
use CommerceMigration\Exception\ConvertException;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;
use CommerceMigration\Service\Convert\Step\ConversionStepInterface;
use CommerceMigration\Service\Database\DiskSpace;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Verify\VerifiedStage;

/**
 * The convert stage: preflight, record, run the steps in order, verify.
 */
class ConvertDatabaseService
{
    private const BLOCKED = 'blocked';
    private const READY = 'ready';
    private const RECORDED = 'recorded';

    /** @var Planner */
    private Planner $planner;

    /** @var ReferenceRecorder */
    private ReferenceRecorder $recorder;

    /** @var ConversionCheck */
    private ConversionCheck $check;

    /** @var VerifiedStage */
    private VerifiedStage $verifiedStage;

    /** @var StageStore */
    private StageStore $stageStore;

    /** @var ConversionStepInterface[] */
    private array $steps;

    private HandoverStore $handover;

    /**
     * @param ConversionStepInterface[] $steps In the order they run.
     */
    public function __construct(
        Planner $planner,
        ReferenceRecorder $recorder,
        ConversionCheck $check,
        VerifiedStage $verifiedStage,
        StageStore $stageStore,
        array $steps,
        HandoverStore $handover
    ) {
        $this->planner = $planner;
        $this->recorder = $recorder;
        $this->check = $check;
        $this->verifiedStage = $verifiedStage;
        $this->stageStore = $stageStore;
        $this->steps = $steps;
        $this->handover = $handover;
    }

    /**
     * @param Conversion $conversion
     * @param VerifyReaderInterface $reader The same database.
     * @param string $statusFile
     * @param bool $approved Whether the owner approved what will be removed.
     * @param string $outputDir
     * @param callable $say Receives each line to show.
     * @param callable $progress Receives each check result.
     * @return bool True when the database is converted and verified, or, without approval, ready to be.
     * @throws ConvertException
     */
    public function execute(
        Conversion $conversion,
        VerifyReaderInterface $reader,
        string $statusFile,
        bool $approved,
        string $outputDir,
        callable $say,
        callable $progress
    ): bool {
        $identity = $reader->identity();
        $this->stageStore->assertMayStart($statusFile, 'convert', $identity);
        $stages = $this->stageStore->read($statusFile);
        if (($stages['convert']['state'] ?? '') === StageStore::DONE) {
            $say('This copy is already converted and verified.');

            return true;
        }

        $copy = $stages['copy'];
        $referenceFile = $conversion->runDir . '/reference.json';
        $saved = is_file($referenceFile) ? json_decode((string) file_get_contents($referenceFile), true) : [];
        // A record from an earlier copy of the same name is worth nothing.
        if (($saved['copy_at'] ?? '') === $copy['at']) {
            $conversion->reference = $saved;
            $conversion->adopt($saved['detected'] ?? []);
        } else {
            $state = $this->start($conversion, $reader, $copy, $approved, $say, $statusFile);
            if ($state !== self::RECORDED) {
                return $state === self::READY;
            }
        }

        $work = function () use ($conversion, $reader, $say, $progress): array {
            foreach ($this->steps as $step) {
                $this->run($conversion, $step, $say);
            }

            return $this->check->execute($conversion, $reader, $progress);
        };

        return $this->verifiedStage->execute('convert', $identity, $statusFile, $outputDir, $work);
    }

    /**
     * Start.
     */
    private function start(
        Conversion $conversion,
        VerifyReaderInterface $reader,
        array $copy,
        bool $approved,
        callable $say,
        string $statusFile
    ): string {
        $conversion->reference = ['cutoff' => $conversion->liveAt ?? time()];
        $conversion->reference['own_id'] = $conversion->alreadyKeyedById();
        foreach ($conversion->reference['own_id'] as $table) {
            $say('Already keyed by the entity id, nothing to translate: ' . $table);
        }

        $detection = (new OwnTableDetector())->execute($conversion);
        $conversion->reference['detected'] = $detection->getDefinitions();
        $conversion->adopt($conversion->reference['detected']);
        foreach ($detection->getNotes() as $note) {
            $say($note);
        }

        $say('Live means live at ' . gmdate('Y-m-d H:i:s', $conversion->reference['cutoff']) . ' UTC.');
        $conversion->reference['revived'] = $this->planner->withoutLiveVersion($conversion);
        foreach ($conversion->reference['revived'] as $entity => $ids) {
            $say("No live version, latest one kept and switched off: $entity, " . count($ids) . ' ids');
        }

        $removals = $this->planner->removals($conversion);
        $conversion->reference['orphan_tables'] = array_keys($this->planner->orphanRemovals($conversion));
        $conversion->reference['orphan_versions'] = array_map(
            static fn (array $conditions): string => implode(' OR ', $conditions),
            $this->planner->orphanVersions($conversion)
        );
        foreach ($removals as $table => $condition) {
            $name = $conversion->database->name($table);
            $count = $conversion->database->value("SELECT COUNT(*) FROM $name t WHERE $condition");
            if ($count !== '0') {
                $say("Will remove and export: $table, $count rows");
            }
        }

        $blockers = [...$detection->getBlockers(), ...$this->planner->blockers($conversion, $removals)];
        $space = (new DiskSpace())->problem($conversion->database);
        if ($space !== '') {
            $blockers[] = $space;
        }

        foreach ($blockers as $blocker) {
            $say('Stops the conversion: ' . $blocker);
        }

        $this->handover->replaceStep(
            $statusFile,
            'convert',
            (new BlockerQuestions())->execute($blockers),
            array_map(
                static fn (string $found): Note => (new Note())->setStep('convert')->setFound($found),
                $detection->getNotes()
            )
        );

        if ($blockers !== []) {
            $say('Nothing was changed.');

            return self::BLOCKED;
        }

        if (!$approved) {
            $say('Nothing was changed. Run again with --approve-removals to convert.');

            return self::READY;
        }

        $baselineFile = dirname((string) $copy['report']) . '/baseline.json';
        if (!is_file($baselineFile)) {
            throw new ConvertException('The record of the verified copy is missing. Run verify again.');
        }

        $baseline = json_decode((string) file_get_contents($baselineFile), true);
        $conversion->reference['duplicates'] = $this->planner->duplicateKeys($conversion);
        $say('Recording the copy before the first change.');
        $reference = $this->recorder->execute($conversion, $reader, $baseline, $removals);
        $conversion->reference += $reference + ['copy_at' => $copy['at'], 'done' => []];
        $this->save($conversion);

        return self::RECORDED;
    }

    /**
     * Run.
     */
    private function run(Conversion $conversion, ConversionStepInterface $step, callable $say): void
    {
        if (in_array($step->name(), $conversion->reference['done'], true)) {
            return;
        }

        $started = microtime(true);
        $step->execute($conversion);
        $conversion->reference['done'][] = $step->name();
        $this->save($conversion);
        $say(sprintf('Step %-16s %.1fs', $step->name(), microtime(true) - $started));
    }

    /**
     * Save.
     */
    private function save(Conversion $conversion): void
    {
        if (!is_dir($conversion->runDir)) {
            mkdir($conversion->runDir, 0700, true);
        }

        $json = json_encode($conversion->reference, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        file_put_contents($conversion->runDir . '/reference.json', $json . "\n");
    }
}
