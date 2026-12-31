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
 * bin/migrate ready: what still stands between this migration and go-live. It changes nothing; the tool never
 * works on a live system, and go or no-go is the owner's decision.
 */
class ReadyCommand extends Command
{
    private const BY_HAND = [
        'Security bulletins checked for the day of cutover',
        'Payments captured or voided; maintenance on; cron and consumers stopped',
        'Final snapshot and media taken, and both backed up with a restore tried',
        'Licences of extensions confirmed',
        'One live payment per method, one shipping label, first exchange with each system',
    ];

    private StageStore $stageStore;

    public function __construct(StageStore $stageStore)
    {
        parent::__construct('ready');
        $this->stageStore = $stageStore;
    }

    protected function configure(): void
    {
        $this->setDescription('Show the go-live checklist for one migration.');
        $this->addArgument('status', InputArgument::REQUIRED, 'Stage record of the rehearsal.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $stages = $this->stageStore->read((string) $input->getArgument('status'));
        $open = 0;
        foreach (array_diff(StageStore::STAGES, ['live']) as $stage) {
            $done = ($stages[$stage]['state'] ?? '') === StageStore::DONE;
            $open += $done ? 0 : 1;
            $output->writeln(sprintf('[%s] %s', $done ? 'x' : ' ', $stage));
        }

        $output->writeln('To confirm yourself:');
        foreach (self::BY_HAND as $item) {
            $output->writeln('[ ] ' . $item);
        }

        $output->writeln($open === 0 ? 'Every stage has passed. Go or no-go is yours.' : "Not ready: $open open.");

        return $open === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
