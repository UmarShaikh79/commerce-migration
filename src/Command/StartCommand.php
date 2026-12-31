<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Data\Guide\StepState;
use CommerceMigration\Service\Guide\ChecklistView;
use CommerceMigration\Service\Guide\GuideStore;
use CommerceMigration\Service\Guide\ProbeInterface;
use CommerceMigration\Service\Guide\StateService;
use CommerceMigration\Service\Guide\StepExecutor;
use CommerceMigration\Service\Guide\StepRunner;
use CommerceMigration\Service\Guide\Steps;
use CommerceMigration\Service\Stage\StageStore;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;

/**
 * Walks through a migration one step at a time. It checks, suggests, asks, runs one step and records it.
 */
class StartCommand extends Command
{
    private const SETTINGS = [
        'project' => 'Folder of the old Commerce project',
        'target' => 'Folder of the new Open Source project',
        'source' => 'Database file of the old store (yaml)',
        'copy' => 'Database file of the copy (yaml)',
        'new' => 'Database file of the upgraded store (yaml)',
        'mysql_path' => 'Folder of mysqldump and mysql (empty if on the path)',
        'definitions' => 'File describing own tables (empty if none)',
        'accept' => 'File of accepted gaps (empty if none)',
        'address' => 'Address the new store answers on (empty for http://localhost/)',
    ];

    private GuideStore $store;

    private StateService $states;

    private StepRunner $runner;

    private ProbeInterface $probe;

    public function __construct(GuideStore $store, StateService $states, StepRunner $runner, ProbeInterface $probe)
    {
        parent::__construct('start');
        $this->store = $store;
        $this->states = $states;
        $this->runner = $runner;
        $this->probe = $probe;
    }

    protected function configure(): void
    {
        $this->setDescription('Walk through a migration one step at a time.');
        $this->addOption('run', null, InputOption::VALUE_REQUIRED, 'Folder of this migration, outside both projects.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $runDir = rtrim((string) $input->getOption('run'), '/');
        if ($runDir === '') {
            $output->writeln('<error>Name a folder for this migration with --run.</error>');

            return Command::FAILURE;
        }

        $settings = $this->store->readSettings($runDir) ?: $this->setUp($input, $output, $runDir);
        if ($settings === []) {
            return Command::FAILURE;
        }

        while (true) {
            $started = microtime(true);
            $states = $this->states->execute($settings, $runDir);
            (new ChecklistView())->show($output, $states, (int) round(microtime(true) - $started));
            $next = (new ChecklistView())->next($states);
            if ($next === null) {
                $output->writeln('<info>Every step is done.</info> `bin/migrate ready` shows what is left to go live.');

                return Command::SUCCESS;
            }

            $step = $this->choose($input, $output, $runDir, $states, $next);
            if ($step === '') {
                $output->writeln('Stopped. Your progress is saved.');

                return Command::SUCCESS;
            }

            if ($next->getKey() === $step && $next->getState() === StateService::CHANGED) {
                $this->states->reopen($runDir, $step);
            }

            $this->runStep($input, $output, $runDir, $settings, $step);
        }
    }

    private function setUp(InputInterface $input, OutputInterface $output, string $runDir): array
    {
        $output->writeln('<comment>First run: where is everything? Passwords are not asked for.</comment>');
        $settings = [];
        foreach (self::SETTINGS as $key => $title) {
            $settings[$key] = $this->read($input, $output, "$title: ");
        }

        foreach (['project', 'target', 'source', 'copy', 'new'] as $needed) {
            if ($settings[$needed] === '' || !file_exists($settings[$needed])) {
                $output->writeln('<error>Not found: ' . self::SETTINGS[$needed] . '. Nothing was saved.</error>');

                return [];
            }
        }

        $this->store->saveSettings($runDir, $settings);

        return $settings;
    }

    /**
     * @param StepState[] $states
     * @return string The step to run, or nothing to stop.
     */
    private function choose(
        InputInterface $input,
        OutputInterface $output,
        string $runDir,
        array $states,
        StepState $next
    ): string {
        $output->writeln('');
        $output->writeln('<comment>Next:</comment> ' . $next->getTitle());
        $output->writeln('<comment>Why: </comment> ' . (new ChecklistView())->why($next));
        $last = $this->store->last($runDir, $next->getKey());
        if (isset($last['seconds'])) {
            $minutes = max(1, (int) round($last['seconds'] / 60));
            $output->writeln("<comment>Time:</comment> about $minutes min, from the last run.");
        }

        while (true) {
            $output->writeln('');
            $output->writeln('  yes    run it');
            $output->writeln('  show   what it will do');
            $output->writeln('  2      pick an earlier step by its number');
            $output->writeln('  stop   leave; progress is saved');
            $typed = strtolower($this->read($input, $output, '> '));
            if ($typed === 'yes') {
                return $next->getKey();
            }

            if ($typed === 'show') {
                $this->describe($output, $runDir, $next->getKey());
                continue;
            }

            if (ctype_digit($typed)) {
                return $this->earlier($input, $output, $states, $next, (int) $typed);
            }

            if ($typed === 'stop' || $typed === '') {
                return '';
            }

            $output->writeln('I did not understand that.');
        }
    }

    /**
     * Only a step that is done, or the next one, may run: nothing is skipped.
     */
    private function earlier(
        InputInterface $input,
        OutputInterface $output,
        array $states,
        StepState $next,
        int $number
    ): string {
        $picked = $states[$number - 1] ?? null;
        if ($picked === null) {
            return $this->refuse($output);
        }

        if ($picked !== $next && $picked->getState() !== StateService::DONE) {
            return $this->refuse($output);
        }

        $typed = $this->read($input, $output, 'Run "' . $picked->getTitle() . '" again? (yes/no) ');

        return strtolower($typed) === 'yes' ? $picked->getKey() : '';
    }

    private function refuse(OutputInterface $output): string
    {
        $output->writeln('<error>That step cannot run yet. Steps are not skipped.</error>');

        return '';
    }

    private function describe(OutputInterface $output, string $runDir, string $step): void
    {
        $settings = $this->store->readSettings($runDir);
        $command = 'bin/migrate ' . $step;
        foreach ($this->runner->arguments($step, $settings, $runDir) as $name => $value) {
            $command .= str_starts_with($name, '--') ? " $name=$value" : " $value";
        }

        $output->writeln(OutputFormatter::escape($command));
    }

    private function runStep(
        InputInterface $input,
        OutputInterface $output,
        string $runDir,
        array $settings,
        string $step
    ): void {
        $approve = function (string $asked) use ($input, $output): bool {
            $output->writeln('');
            $output->writeln("<comment>This needs its own approval ($asked). Read what is listed above.</comment>");

            return strtolower($this->read($input, $output, 'Do you approve it? (yes/no) ')) === 'yes';
        };
        $executor = new StepExecutor($this->runner, $this->store, $this->probe, new StageStore());
        $passed = $executor->execute(
            $this->getApplication(),
            $step,
            $settings,
            $runDir,
            static fn (): OutputInterface => $output,
            $approve
        );
        if ($passed !== null) {
            $output->writeln($passed ? '<info>Done and recorded.</info>' : '<fg=red>Not passed. Recorded.</>');
        }
    }

    /**
     * @return string What was typed; nothing when nobody is there to type, so that nothing runs.
     */
    private function read(InputInterface $input, OutputInterface $output, string $prompt): string
    {
        try {
            return trim((string) $this->getHelper('question')->ask($input, $output, new Question($prompt)));
        } catch (MissingInputException $exception) {
            return '';
        }
    }
}
