<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Service\Stage\StageStore;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate status
 */
class StatusCommand extends Command
{
    /** @var \CommerceMigration\Service\Stage\StageStore */
    private StageStore $stageStore;

    public function __construct(StageStore $stageStore)
    {
        parent::__construct('status');
        $this->stageStore = $stageStore;
    }

    protected function configure(): void
    {
        $this->setDescription('Show which stages of a migration have passed verification.');
        $this->addArgument('file', InputArgument::REQUIRED, 'The status.yaml of the migration.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $stages = $this->stageStore->read((string) $input->getArgument('file'));
        foreach (StageStore::STAGES as $stage) {
            $record = $stages[$stage] ?? [];
            $state = $record['state'] ?? 'not started';
            $output->writeln(sprintf('%-12s %-12s %s', $stage, $state, $record['at'] ?? ''));
        }

        return Command::SUCCESS;
    }
}
