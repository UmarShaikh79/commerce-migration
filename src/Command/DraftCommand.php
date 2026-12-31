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

use CommerceMigration\Service\Handover\DraftService;
use CommerceMigration\Service\Handover\HandoverStore;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Asks the local model about the open questions. Writes drafts only.
 */
class DraftCommand extends Command
{
    private HandoverStore $store;

    private DraftService $drafts;

    public function __construct(HandoverStore $store, DraftService $drafts)
    {
        parent::__construct('draft');
        $this->store = $store;
        $this->drafts = $drafts;
    }

    protected function configure(): void
    {
        $this->setDescription('Draft answers to open questions with the local model, from the old store\'s code.');
        $this->addOption('status', null, InputOption::VALUE_REQUIRED, 'The status.yaml of the migration.');
        $this->addOption('source', null, InputOption::VALUE_REQUIRED, 'The old project, only read.');
        $this->addOption('model', null, InputOption::VALUE_REQUIRED, 'Ollama model on this machine.', 'gpt-oss:20b');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $status = (string) $input->getOption('status');
        $source = (string) realpath((string) $input->getOption('source'));
        if ($status === '' || (string) $input->getOption('source') === '' || $source === '') {
            $output->writeln('<error>Name the stage record with --status and the old project with --source.</error>');

            return Command::FAILURE;
        }

        $open = array_values(array_filter(
            $this->store->read($status)->getQuestions(),
            static fn ($question): bool => $question->getState() === HandoverStore::OPEN
        ));
        foreach ($open as $index => $question) {
            $number = $index + 1;
            $output->writeln("Reading the code and asking the model (question $number of " . count($open) . ')...');

            $reason = $this->drafts->execute($status, $question, $source, (string) $input->getOption('model'));
            $result = $reason === '' ? 'drafted' : "left open: $reason";
            $output->writeln($question->getId() . ': ' . $result);
        }

        return Command::SUCCESS;
    }
}
