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

use CommerceMigration\Service\Handover\HandoverStore;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Lists what a migration still has to decide.
 */
class QuestionsCommand extends Command
{
    private HandoverStore $store;

    public function __construct(HandoverStore $store)
    {
        parent::__construct('questions');
        $this->store = $store;
    }

    protected function configure(): void
    {
        $this->setDescription('List what the steps of a migration could not answer.');
        $this->addOption('status', null, InputOption::VALUE_REQUIRED, 'The status.yaml of the migration.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $status = (string) $input->getOption('status');
        if ($status === '') {
            $output->writeln('<error>Name the stage record with --status.</error>');

            return Command::FAILURE;
        }

        $record = $this->store->read($status);
        foreach ($record->getQuestions() as $question) {
            $output->writeln(sprintf('%-9s %-10s %s', $question->getState(), $question->getStep(), $question->getId()));
            $output->writeln('          ' . $question->getFound() . $this->facts($question->getFacts()));
            $output->writeln('          Answer goes to: ' . $question->getAnswerGoesTo());
            if ($question->getReason() !== '') {
                $output->writeln('          Left open: ' . $question->getReason());
            }
        }

        if ($record->getQuestions() === []) {
            $output->writeln('Nothing is recorded as open.');
        }

        $output->writeln(count($record->getNotes()) . ' notes in ' . $this->store->path($status));

        return Command::SUCCESS;
    }

    private function facts(array $facts): string
    {
        $parts = [];
        foreach ($facts as $name => $value) {
            $parts[] = "$name $value";
        }

        return $parts === [] ? '' : ' (' . implode(', ', $parts) . ')';
    }
}
