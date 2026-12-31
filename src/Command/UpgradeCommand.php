<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Exception\AssessException;
use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\Upgrade\UpgradeDatabaseService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate upgrade
 */
class UpgradeCommand extends Command
{
    private UpgradeDatabaseService $upgrade;

    private DatabaseConfigLoader $configLoader;

    private string $workDir;

    public function __construct(UpgradeDatabaseService $upgrade, DatabaseConfigLoader $configLoader, string $workDir)
    {
        parent::__construct('upgrade');
        $this->upgrade = $upgrade;
        $this->configLoader = $configLoader;
        $this->workDir = $workDir;
    }

    /**
     * Declares the options.
     */
    protected function configure(): void
    {
        $this->setDescription('Upgrade a duplicate of the converted copy with Magento Open Source, and reindex.');
        $required = InputOption::VALUE_REQUIRED;
        $this->addOption('from', null, $required, 'Database configuration file of the converted copy.');
        $this->addOption('to', null, $required, 'Database configuration file of the database to upgrade.');
        $this->addOption('project', null, $required, 'Magento Open Source project whose env.php uses --to.');
        $this->addOption('mysql-path', null, $required, 'Folder of mysqldump and mysql.', '');
        $this->addOption('approve-drops', null, InputOption::VALUE_NONE, 'Accept what the dry run would drop.');
        $url = 'Address the test copy answers on.';
        $this->addOption('base-url', null, $required, $url, 'http://localhost/');
        $cutover = 'This copy goes live: keep mail, payments and addresses as they are.';
        $this->addOption('for-cutover', null, InputOption::VALUE_NONE, $cutover);
        $classes = 'Clear attribute references to classes of other vendors that the project does not have.';
        $this->addOption('approve-classes', null, InputOption::VALUE_NONE, $classes);
        $this->addOption('status', null, $required, 'Stage record of this migration.');
    }

    /**
     * Runs the upgrade and reports the result as an exit code.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $fromFile = (string) $input->getOption('from');
            $toFile = (string) $input->getOption('to');
            if ($fromFile === '' || $toFile === '') {
                throw new UpgradeException('Give --from and --to a database configuration file each.');
            }

            $from = $this->configLoader->load($fromFile);
            $workDir = $this->workDir . '/' . $from->getDatabase();
            $status = (string) $input->getOption('status');
            $passed = $this->upgrade->execute(
                $from,
                $this->configLoader->load($toFile),
                (string) $input->getOption('project'),
                (string) $input->getOption('mysql-path'),
                (bool) $input->getOption('approve-drops'),
                $status === '' ? $workDir . '/status.yaml' : $status,
                $workDir . '/upgrade/' . date('Ymd-His'),
                fn (string $line) => $output->writeln($line),
                (string) $input->getOption('base-url'),
                (bool) $input->getOption('for-cutover'),
                (bool) $input->getOption('approve-classes')
            );
        } catch (AssessException | UpgradeException | VerifyException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        } catch (\PDOException $exception) {
            // Errors about tables and columns (42S) hold names only; others can quote row values.
            $detail = str_starts_with((string) $exception->getCode(), '42S') ? ' ' . $exception->getMessage() : '';
            $output->writeln('<error>A database query failed (code ' . $exception->getCode() . ').' . $detail . '</error>');

            return Command::FAILURE;
        }

        return $passed ? Command::SUCCESS : Command::FAILURE;
    }
}
