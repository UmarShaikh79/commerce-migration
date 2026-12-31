<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Shell;

use CommerceMigration\Data\Guide\StepState;
use CommerceMigration\Service\Guide\ChecklistView;
use CommerceMigration\Service\Guide\GuideStore;
use CommerceMigration\Service\Guide\StateService;
use CommerceMigration\Service\Guide\StepExecutor;
use CommerceMigration\Service\Guide\Steps;
use CommerceMigration\Service\Handover\HandoverStore;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\StreamableInputInterface;

/**
 * The conversation once everything is set up: what the person types, and what is done about it.
 */
class Migration
{
    private const CHANGES = [
        'assess' => 'It reads the old store\'s code and writes a report. Nothing is changed.',
        'code' => 'It writes proposals for the old custom code into your working folder. Nothing is changed.',
        'copy' => 'It creates the copy database and loads the old data into it, then compares both.',
        'convert' => 'It changes the copy database to the Open Source structure. It asks before removing rows.',
        'upgrade' => 'It creates the new database from the copy, adds modules to the new store and upgrades it.',
        'components' => 'It reads the copy and lists features that are not rebuilt. Nothing is changed.',
        'verify-store' => 'It reads the upgraded store and checks it. Nothing is changed.',
    ];

    /** The full check of a step. Running one records its stage again, so only the latest done step has one. */
    private const CHECKS = ['copy' => 'verify', 'components' => 'components', 'verify-store' => 'verify-store'];

    private const BACK = [
        'databases' => ['source', 'copy', 'new'],
        'old code' => ['project'],
        'new store' => ['target'],
    ];

    private const FILES = ['definitions file' => 'definitions', 'accepted gaps file' => 'accept'];

    private const LOG_LINES = 60;

    private StateService $states;

    private StepExecutor $executor;

    private GuideStore $store;

    private HandoverStore $handover;

    private SetupService $setup;

    private ChecklistView $view;

    public function __construct(
        StateService $states,
        StepExecutor $executor,
        GuideStore $store,
        HandoverStore $handover,
        SetupService $setup,
        ChecklistView $view
    ) {
        $this->states = $states;
        $this->executor = $executor;
        $this->store = $store;
        $this->handover = $handover;
        $this->setup = $setup;
        $this->view = $view;
    }

    public function execute(Application $application, Conversation $talk, string $folder, array $settings): void
    {
        $states = $this->checklist($talk, $settings, $folder);
        while (true) {
            $next = $this->view->next($states);
            $word = $this->ask($talk, $folder, $next);
            if ($word === 'yes' && $next !== null) {
                $this->runStep($application, $talk, $folder, $settings, $next);
                $states = $this->checklist($talk, $settings, $folder);
                continue;
            }

            if ($word === 'status') {
                $states = $this->checklist($talk, $settings, $folder);
            }

            if ($word === 'back') {
                $settings = $this->back($talk, $folder, $settings);
                $states = $this->checklist($talk, $settings, $folder);
            }

            if ($word === 'next') {
                $talk->tell($next === null ? 'Nothing: every step is done.' : $this->view->why($next));
            }

            if ($word === 'show') {
                $talk->tell($next === null ? 'Nothing is left to run.' : self::CHANGES[$next->getKey()]);
            }

            if ($word === 'log') {
                $this->log($talk, $folder);
            }

            if ($word === 'questions') {
                $this->questions($application, $talk, $folder, $settings);
            }

            if ($word === 'check') {
                $this->check($application, $talk, $folder, $settings, $states);
            }
        }
    }

    /**
     * @return StepState[]
     */
    private function checklist(Conversation $talk, array $settings, string $folder): array
    {
        $started = microtime(true);
        $states = $this->states->execute($settings, $folder);
        $this->view->show($talk->getOutput(), $states, (int) round(microtime(true) - $started));

        return $states;
    }

    private function ask(Conversation $talk, string $folder, ?StepState $next): string
    {
        $talk->say('');
        if ($next === null) {
            return $talk->choose('<info>Every step is done.</info> Type a word, or "quit".', []);
        }

        $last = $this->store->last($folder, $next->getKey());
        $time = isset($last['seconds']) ? ', about ' . max(1, (int) round($last['seconds'] / 60)) . ' min' : '';

        return $talk->choose(
            '<comment>Next:</comment> ' . $next->getTitle() . "$time. Shall I run it? (yes/no)",
            ['yes' => 'run "' . $next->getTitle() . '"', 'no' => 'not now']
        );
    }

    private function runStep(
        Application $application,
        Conversation $talk,
        string $folder,
        array $settings,
        StepState $next
    ): void {
        $step = $next->getKey();
        if ($next->getState() === StateService::CHANGED) {
            $this->states->reopen($folder, $step);
        }

        $log = "$folder/logs/$step.log";
        @unlink($log);
        $talk->say('Running "' . $next->getTitle() . '". Everything it prints goes to its log.');
        $passed = $this->executor->execute(
            $application,
            $step,
            $settings,
            $folder,
            static fn (): StepLog => new StepLog($talk->getOutput(), $log),
            static function (string $asked) use ($talk): bool {
                $what = str_replace(['--approve-', '-'], ['', ' '], $asked);
                $talk->say("<comment>This needs its own yes ($what). Read what is listed above, or in the log.</comment>");

                return $talk->choose('Do you approve? (yes/no)', ['yes' => "approve $what", 'no' => 'stop']) === 'yes';
            }
        );
        $this->store->add($folder, ['step' => 'window', 'ran' => $step]);
        if ($passed === null) {
            $talk->say('Not approved. Nothing more was done.');

            return;
        }

        $talk->say($passed ? '<info>+ Passed.</info>' : '<fg=red>x Not passed.</> Type "log" to see why.');
        if (!$passed && $this->hasOpenQuestion($folder)) {
            $talk->say('Something is waiting for your decision: type "questions".');
        }
    }

    private function log(Conversation $talk, string $folder): void
    {
        $files = glob("$folder/logs/*.log") ?: [];
        usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
        if ($files === []) {
            $talk->say('Nothing has run in this folder yet.');

            return;
        }

        foreach (array_slice((array) file($files[0], FILE_IGNORE_NEW_LINES), -self::LOG_LINES) as $line) {
            $talk->tell($line);
        }

        $talk->tell('The whole log: ' . $files[0]);
    }

    private function hasOpenQuestion(string $folder): bool
    {
        foreach ($this->handover->read("$folder/status.yaml")->getQuestions() as $question) {
            if (in_array($question->getState(), [HandoverStore::OPEN, HandoverStore::DRAFTED], true)) {
                return true;
            }
        }

        return false;
    }

    private function questions(Application $application, Conversation $talk, string $folder, array $settings): void
    {
        $status = "$folder/status.yaml";
        if (!$this->hasOpenQuestion($folder)) {
            $talk->say('Nothing is waiting for you.');

            return;
        }

        $statuses = [];
        foreach ($this->handover->read($status)->getQuestions() as $question) {
            if (!in_array($question->getState(), [HandoverStore::OPEN, HandoverStore::DRAFTED], true)) {
                continue;
            }

            $talk->tell('  - ' . $question->getFound() . ' (' . $question->getId() . ')');
            $talk->tell('    Answer goes to: ' . $question->getAnswerGoesTo());
            if (str_starts_with($question->getId(), 'company.status.')) {
                $statuses[] = $question->getId();
            }
        }

        if ($statuses === []) {
            return;
        }

        $ask = 'Shall I ask the local model to draft the company statuses, then go through them with you? (yes/no)';
        if ($talk->choose($ask, ['yes' => 'draft and review', 'no' => 'leave them']) !== 'yes') {
            return;
        }

        $this->call($application, $talk, 'draft', ['--status' => $status, '--source' => $settings['project']]);
        $by = $talk->text('Your name, to record who approves:');
        foreach ($statuses as $id) {
            $this->call($application, $talk, 'approve', [
                'id' => $id,
                '--status' => $status,
                '--project' => $settings['target'],
                '--by' => $by,
            ]);
        }
    }

    /**
     * @param StepState[] $states
     */
    private function check(
        Application $application,
        Conversation $talk,
        string $folder,
        array $settings,
        array $states
    ): void {
        $done = array_filter($states, static fn (StepState $state): bool => $state->getState() === StateService::DONE);
        $latest = $done === [] ? '' : end($done)->getKey();
        if (!isset(self::CHECKS[$latest])) {
            $talk->say('There is no separate full check for the latest done step. "status" looks again.');

            return;
        }

        $arguments = [
            'verify' => [
                '--source' => $settings['source'],
                '--copy' => $settings['copy'],
                '--status' => "$folder/status.yaml",
                '--output' => "$folder/check",
            ],
            'components' => ['--from' => $settings['copy'], '--status' => "$folder/status.yaml"],
            'verify-store' => [
                '--from' => $settings['copy'],
                '--to' => $settings['new'],
                '--project' => $settings['target'],
                '--original' => $settings['source'],
                '--old-project' => $settings['project'],
                '--status' => "$folder/status.yaml",
                '--report-only' => true,
            ],
        ];
        $name = self::CHECKS[$latest];
        if (($settings['accept'] ?? '') !== '' && $name !== 'verify') {
            $arguments[$name]['--accept'] = $settings['accept'];
        }

        $talk->say('Running the full check. It changes nothing in your databases.');
        $this->call($application, $talk, $name, $arguments[$name]);
    }

    private function call(Application $application, Conversation $talk, string $command, array $arguments): void
    {
        $input = new ArrayInput($arguments);
        $parent = $talk->getInput();
        if ($parent instanceof StreamableInputInterface && $parent->getStream() !== null) {
            $input->setStream($parent->getStream());
        }

        $input->setInteractive($parent->isInteractive());
        try {
            $application->find($command)->run($input, $talk->getOutput());
        } catch (\Exception $exception) {
            $talk->say('<error>' . OutputFormatter::escape($exception->getMessage()) . '</error>');
        }
    }

    private function back(Conversation $talk, string $folder, array $settings): array
    {
        $parts = array_merge(array_keys(self::BACK), array_keys(self::FILES));
        $talk->say('Which answer do you want to change?');
        foreach ($parts as $index => $part) {
            $talk->say(sprintf('  %d. %s', $index + 1, $part));
        }

        $part = $parts[(int) $talk->text('Type its number:') - 1] ?? '';
        if (isset(self::FILES[$part])) {
            $file = $talk->text('Give the file, or "none":');
            $settings[self::FILES[$part]] = is_file($file) ? (string) realpath($file) : '';
            $talk->say(is_file($file) || $file === 'none' ? 'Saved.' : 'There is no such file; none is set.');
            $this->store->saveSettings($folder, $settings);

            return $settings;
        }

        if ($part === '') {
            $talk->say('Nothing was changed.');

            return $settings;
        }

        $this->store->saveSettings($folder, array_diff_key($settings, array_flip(self::BACK[$part])));

        return $this->setup->execute($talk, $folder);
    }
}
