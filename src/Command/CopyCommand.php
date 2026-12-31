<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\Exception\AssessException;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\Service\Copy\CopyDatabaseService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate copy
 */
class CopyCommand extends Command
{
    /** @var \CommerceMigration\Service\Copy\CopyDatabaseService */
    private CopyDatabaseService $copyDatabase;

    /** @var string */
    private string $workDir;

    public function __construct(CopyDatabaseService $copyDatabase, string $workDir)
    {
        parent::__construct('copy');
        $this->copyDatabase = $copyDatabase;
        $this->workDir = $workDir;
    }

    protected function configure(): void
    {
        $this->setDescription('Copy the source database into a new one, then verify it. Never drops anything.');
        $this->addOption('source', null, InputOption::VALUE_REQUIRED, 'Database configuration file of the source.');
        $this->addOption('copy', null, InputOption::VALUE_REQUIRED, 'Database configuration file of the new copy.');
        $this->addOption(
            'accept-non-unique',
            null,
            InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
            'A broken unique key to create as non-unique, as table.index.'
        );
        $this->addOption('mysql-path', null, InputOption::VALUE_REQUIRED, 'Folder of mysqldump and mysql.', '');
        $this->addOption('skip-binlog', null, InputOption::VALUE_NONE, 'Keep the import out of the binary log.');
        $this->addOption('status', null, InputOption::VALUE_REQUIRED, 'Stage record of this migration.');
        $this->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Report folder.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $target = (string) $input->getOption('output');
        if ($target === '') {
            $target = $this->workDir . '/verify-' . date('Ymd-His');
        }

        $progress = function (CheckResult $result) use ($output): void {
            $state = $result->getFailures() === [] ? 'passed' : 'FAILED';
            $output->writeln(sprintf('%-16s %s', $result->getName(), $state));
        };

        try {
            $passed = $this->copyDatabase->execute(
                (string) $input->getOption('source'),
                (string) $input->getOption('copy'),
                (array) $input->getOption('accept-non-unique'),
                (string) $input->getOption('mysql-path'),
                (bool) $input->getOption('skip-binlog'),
                (string) $input->getOption('status'),
                $target,
                $progress
            );
        } catch (AssessException | VerifyException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        } catch (\PDOException $exception) {
            $output->writeln('<error>A database query failed (code ' . $exception->getCode() . ').</error>');

            return Command::FAILURE;
        }

        $output->writeln('Report: ' . $target . '/report.md');
        if (!$passed) {
            $output->writeln('<error>The copy did not pass. The next stage will not start.</error>');

            return Command::FAILURE;
        }

        $output->writeln('The copy passed. The next stage may start.');

        return Command::SUCCESS;
    }
}
