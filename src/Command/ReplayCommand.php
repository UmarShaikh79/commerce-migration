<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Exception\VerifyException;
use CommerceMigration\Service\Replay\ReplayHistory;
use CommerceMigration\Service\Replay\ReplayPlanValidator;
use CommerceMigration\Service\Replay\RunFingerprint;
use CommerceMigration\Service\Stage\StageStore;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * bin/migrate replay: the whole run from a fresh snapshot, timed, stopping at the first failure.
 */
class ReplayCommand extends Command
{
    private ReplayPlanValidator $validator;

    private ReplayHistory $history;

    private StageStore $stageStore;

    private string $toolDir;

    public function __construct(
        ReplayPlanValidator $validator,
        ReplayHistory $history,
        StageStore $stageStore,
        string $toolDir
    ) {
        parent::__construct('replay');
        $this->validator = $validator;
        $this->history = $history;
        $this->stageStore = $stageStore;
        $this->toolDir = $toolDir;
    }

    protected function configure(): void
    {
        $this->setDescription('Rehearse the whole migration from a plan file.');
        $this->addOption('plan', null, InputOption::VALUE_REQUIRED, 'Plan file: the options of every step.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $file = (string) $input->getOption('plan');
            if (!is_file($file)) {
                throw new VerifyException('Plan file not found: ' . $file);
            }

            $steps = (array) (Yaml::parseFile($file)['steps'] ?? []);
            $this->validator->validate($steps);
        } catch (VerifyException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $runDir = $this->toolDir . '/work/replay/' . pathinfo($file, PATHINFO_FILENAME);
        $status = $runDir . '/' . date('Ymd-His') . '/status.yaml';
        $seconds = [];
        $passed = true;
        // Taken before the first step, so a change made while it runs shows up at the next rehearsal.
        $fingerprint = (new RunFingerprint($this->toolDir))->execute($file, $steps);
        foreach (ReplayPlanValidator::STEPS as $step) {
            $arguments = ['--status' => $status];
            foreach ($steps[$step] as $option => $value) {
                $arguments['--' . $option] = $value;
            }

            $output->writeln('<info>Step ' . $step . '</info>');
            $start = time();
            $code = $this->getApplication()->find($step)->run(new ArrayInput($arguments), $output);
            $seconds[$step] = time() - $start;
            if ($code !== Command::SUCCESS) {
                $passed = false;
                $output->writeln('<error>Stopped at ' . $step . '. Fix it and rehearse again.</error>');
                break;
            }
        }

        $history = $runDir . '/history.yaml';
        $this->history->add($history, $passed, $seconds, $fingerprint);
        $changed = $this->history->changed($history);
        if ($changed !== []) {
            $output->writeln('Changed since the rehearsal before: ' . implode(', ', $changed) . '.');
        }
        $output->writeln('Time taken: ' . array_sum($seconds) . ' seconds.');
        if ($passed && $this->history->isRehearsed($history)) {
            $database = $this->stageStore->read($status)['verify']['database'];
            $this->stageStore->record($status, 'replay', StageStore::DONE, $database, $history);
            $output->writeln('Two rehearsals in a row have passed. Record: ' . $status);
        }

        return $passed ? Command::SUCCESS : Command::FAILURE;
    }
}
