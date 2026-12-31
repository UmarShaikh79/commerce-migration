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

use CommerceMigration\Data\Handover\Draft;
use CommerceMigration\Data\Handover\Question;
use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\Service\Handover\AnswerRenderer;
use CommerceMigration\Service\Handover\CompanyStatusWriter;
use CommerceMigration\Service\Handover\FollowUpService;
use CommerceMigration\Service\Handover\HandoverStore;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question as Prompt;

/**
 * Shows one draft with its evidence and writes the answer only when a person accepts it.
 */
class ApproveCommand extends Command
{
    private const PREFIX = 'company.status.';
    private const FLAGS = ['can-login' => 'can_login', 'can-order' => 'can_order'];

    private HandoverStore $store;

    private CompanyStatusWriter $writer;

    private FollowUpService $followUp;

    private AnswerRenderer $renderer;

    public function __construct(
        HandoverStore $store,
        CompanyStatusWriter $writer,
        FollowUpService $followUp,
        AnswerRenderer $renderer
    ) {
        parent::__construct('approve');
        $this->store = $store;
        $this->writer = $writer;
        $this->followUp = $followUp;
        $this->renderer = $renderer;
    }

    protected function configure(): void
    {
        $this->setDescription('Look at one draft and accept, change or reject it.');
        $this->addArgument('id', InputArgument::REQUIRED, 'The question, as `questions` lists it.');
        $this->addOption('status', null, InputOption::VALUE_REQUIRED, 'The status.yaml of the migration.');
        $this->addOption('project', null, InputOption::VALUE_REQUIRED, 'The new project the answer is written to.');
        $this->addOption('by', null, InputOption::VALUE_REQUIRED, 'Your name.');
        $this->addOption('label', null, InputOption::VALUE_REQUIRED, 'Use this label instead of the drafted one.');
        $this->addOption('can-login', null, InputOption::VALUE_REQUIRED, 'yes or no, instead of the draft.');
        $this->addOption('can-order', null, InputOption::VALUE_REQUIRED, 'yes or no, instead of the draft.');
        $this->addOption('accept', null, InputOption::VALUE_NONE, 'Accept without being asked.');
        $this->addOption('reject', null, InputOption::VALUE_REQUIRED, 'Reject the draft, saying why.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $status = (string) $input->getOption('status');
        $by = trim((string) $input->getOption('by'));
        if ($status === '' || $by === '') {
            return $this->fail($output, 'Name the stage record with --status and yourself with --by.');
        }

        $question = $this->store->question($status, (string) $input->getArgument('id'));
        if ($question === null) {
            return $this->fail($output, 'There is no such question. `questions` lists them.');
        }

        $reason = trim((string) $input->getOption('reject'));
        if ($reason !== '') {
            $this->decide($status, $question->setReason($reason), HandoverStore::REJECTED, $by);
            $output->writeln('Rejected.');

            return Command::SUCCESS;
        }

        return $this->accept($input, $output, $status, $question, $by);
    }

    private function accept(
        InputInterface $input,
        OutputInterface $output,
        string $status,
        Question $question,
        string $by
    ): int {
        if (!str_starts_with($question->getId(), self::PREFIX)) {
            return $this->fail($output, 'Write this answer yourself in ' . $question->getAnswerGoesTo() . '.');
        }

        $project = (string) $input->getOption('project');
        if ($project === '' || !is_dir($project)) {
            return $this->fail($output, 'Name the new project with --project.');
        }

        $draft = $this->store->readDraft($status, $question->getId());
        $answer = $this->answer($input, $draft);
        if ($answer === null) {
            return $this->fail($output, 'There is no full answer. Give --label, --can-login and --can-order.');
        }

        $this->show($output, $question, $draft, $answer);
        if (!$input->getOption('accept')) {
            [$choice, $answer] = $this->choose($input, $output, $status, $draft, $answer);
            if ($choice === 'no') {
                $why = $this->read($input, $output, 'Why? ') ?: 'Rejected while approving.';
                $this->decide($status, $question->setReason($why), HandoverStore::REJECTED, $by);
                $output->writeln('Rejected.');

                return Command::SUCCESS;
            }

            if ($choice !== 'yes') {
                $output->writeln('Nothing was written.');

                return Command::SUCCESS;
            }
        }

        try {
            $number = (int) substr($question->getId(), strlen(self::PREFIX));
            $this->writer->execute($project, $number, $answer, $by, gmdate('Y-m-d'));
        } catch (UpgradeException $exception) {
            return $this->fail($output, $exception->getMessage());
        }

        $this->decide($status, $question->setReason(''), HandoverStore::APPROVED, $by);
        $output->writeln('Written to the project.');

        return Command::SUCCESS;
    }

    /**
     * @return array|null label, can_login and can_order, from the options over the draft.
     */
    private function answer(InputInterface $input, ?Draft $draft): ?array
    {
        $answer = $draft === null ? [] : $draft->getAnswer();
        if ((string) $input->getOption('label') !== '') {
            $answer['label'] = (string) $input->getOption('label');
        }

        foreach (self::FLAGS as $option => $field) {
            $value = $input->getOption($option);
            if ($value === null) {
                continue;
            }

            $answer[$field] = ['yes' => true, 'no' => false][$value] ?? null;
        }

        $complete = isset($answer['label'], $answer['can_login'], $answer['can_order']);

        return $complete ? $answer : null;
    }

    /**
     * @return array The choice (yes, no or nothing) and the answer as it stands.
     */
    private function choose(
        InputInterface $input,
        OutputInterface $output,
        string $status,
        ?Draft $draft,
        array $answer
    ): array {
        while (true) {
            $this->renderer->section($output, 'Your choice', [
                'yes     save this answer',
                'no      reject it',
                'change  give your own values',
                'or type a question, for example: why can they not order?',
            ]);
            $typed = $this->read($input, $output, '> ');
            $word = strtolower($typed);
            if (in_array($word, ['yes', 'no', ''], true)) {
                return [$word, $answer];
            }

            if ($word === 'change') {
                $answer = $this->change($input, $output, $answer);
                $this->showValues($output, $answer);
                continue;
            }

            $this->ask($output, $status, $draft, $typed);
        }
    }

    private function ask(OutputInterface $output, string $status, ?Draft $draft, string $typed): void
    {
        if ($draft === null) {
            $output->writeln('<error>There is no draft to ask about.</error>');

            return;
        }

        $output->writeln('Reading the code and asking the model. This takes a minute or two...');
        $reply = $this->followUp->execute($status, $draft, $typed);
        if (isset($reply['error'])) {
            $output->writeln('<error>' . $reply['error'] . '</error>');

            return;
        }

        $this->renderer->explanation($output, $reply['explanation']);
        $this->renderer->proof($output, $reply['quotes'], $reply['unproven']);
    }

    private function change(InputInterface $input, OutputInterface $output, array $answer): array
    {
        $label = $this->read($input, $output, 'Label (empty keeps it): ');
        $answer['label'] = $label === '' ? $answer['label'] : $label;
        foreach (['can_login' => 'Can log in', 'can_order' => 'Can order'] as $field => $title) {
            $value = strtolower($this->read($input, $output, "$title, yes or no (empty keeps it): "));
            $answer[$field] = ['yes' => true, 'no' => false][$value] ?? $answer[$field];
        }

        return $answer;
    }

    /**
     * @return string What was typed; nothing when nobody is there to type.
     */
    private function read(InputInterface $input, OutputInterface $output, string $prompt): string
    {
        try {
            return trim((string) $this->getHelper('question')->ask($input, $output, new Prompt($prompt)));
        } catch (MissingInputException $exception) {
            return '';
        }
    }

    private function show(OutputInterface $output, Question $question, ?Draft $draft, array $answer): void
    {
        $output->writeln('');
        $output->writeln('<info>' . $question->getId() . '</info> - ' . $question->getFound());
        $this->showValues($output, $answer);
        if ($draft === null) {
            return;
        }

        $this->renderer->explanation($output, $draft->getExplanation());
        $this->renderer->proof($output, $draft->getQuotes());
        $output->writeln('');
        $output->writeln('Drafted by ' . $draft->getModel() . '. The lines exist; check they mean what it says.');
    }

    private function showValues(OutputInterface $output, array $answer): void
    {
        $this->renderer->section($output, 'Answer', [
            'label: ' . $answer['label'],
            'can log in: ' . ($answer['can_login'] ? 'yes' : 'no'),
            'can order: ' . ($answer['can_order'] ? 'yes' : 'no'),
        ]);
    }

    private function decide(string $status, Question $question, string $state, string $by): void
    {
        $this->store->update($status, $question->setState($state)->setBy($by)->setAt(gmdate('c')));
    }

    private function fail(OutputInterface $output, string $message): int
    {
        $output->writeln("<error>$message</error>");

        return Command::FAILURE;
    }
}
