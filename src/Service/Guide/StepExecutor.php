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

use CommerceMigration\Exception\ProbeException;
use CommerceMigration\Service\Stage\StageStore;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Runs one step after a yes, asks separately for anything more, and records how it went.
 */
class StepExecutor
{
    private StepRunner $runner;

    private GuideStore $store;

    private ProbeInterface $probe;

    private StageStore $stageStore;

    public function __construct(StepRunner $runner, GuideStore $store, ProbeInterface $probe, StageStore $stageStore)
    {
        $this->runner = $runner;
        $this->store = $store;
        $this->probe = $probe;
        $this->stageStore = $stageStore;
    }

    /**
     * @param Application $application
     * @param string $step
     * @param array $settings
     * @param string $runDir
     * @param callable $newOutput Gives the output of one attempt.
     * @param callable $approve Asked with an approval the step needs; true only for a typed yes.
     * @return bool|null Whether it passed; null when the approval was not given.
     */
    public function execute(
        Application $application,
        string $step,
        array $settings,
        string $runDir,
        callable $newOutput,
        callable $approve
    ): ?bool {
        $arguments = $this->runner->arguments($step, $settings, $runDir);
        while (true) {
            $started = time();
            $output = $newOutput();
            $tee = new TeeOutput($output);
            $passed = $this->passed($step, $runDir, $this->call($application, $step, $arguments, $tee));
            $asked = $this->runner->approvalAsked($tee->getPrinted(), $arguments);
            if ($passed || $asked === '') {
                break;
            }

            if (!$approve($asked)) {
                $this->store->add($runDir, ['step' => $step, 'answer' => "no to $asked"]);

                return null;
            }

            $this->store->add($runDir, ['step' => $step, 'answer' => "yes to $asked"]);
            $arguments[$asked] = true;
        }

        $this->record($step, $settings, $runDir, $passed, time() - $started);

        return $passed;
    }

    private function call(Application $application, string $step, array $arguments, OutputInterface $output): int
    {
        $input = new ArrayInput($arguments);
        $input->setInteractive(false);
        try {
            return $application->find($step)->run($input, $output);
        } catch (\Exception $exception) {
            $output->writeln('<error>' . OutputFormatter::escape($exception->getMessage()) . '</error>');

            return Command::FAILURE;
        }
    }

    private function passed(string $step, string $runDir, int $code): bool
    {
        if ($code !== Command::SUCCESS) {
            return false;
        }

        $stage = Steps::STAGES[$step] ?? '';
        if ($stage === '') {
            return true;
        }

        $record = $this->stageStore->read("$runDir/status.yaml");

        return ($record[$stage]['state'] ?? '') === StageStore::DONE;
    }

    private function record(string $step, array $settings, string $runDir, bool $passed, int $seconds): void
    {
        $entry = ['step' => $step, 'answer' => 'yes', 'seconds' => $seconds];
        $entry['result'] = $passed ? GuideStore::PASSED : GuideStore::FAILED;
        if ($passed) {
            try {
                $entry['seen'] = $this->probe->look($step, $settings, $runDir);
            } catch (ProbeException $exception) {
                // Looked at again, and remembered, the next time the list is built.
                unset($entry['seen']);
            }
        }

        $this->store->add($runDir, $entry);
    }
}
