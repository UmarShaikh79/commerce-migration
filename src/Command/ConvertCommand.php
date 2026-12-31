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
use CommerceMigration\Exception\ConvertException;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\Service\Convert\ConvertFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate convert
 */
class ConvertCommand extends Command
{
    /** @var ConvertFactory */
    private ConvertFactory $factory;

    /**
     * Takes what the class works with.
     */
    public function __construct(ConvertFactory $factory)
    {
        parent::__construct('convert');
        $this->factory = $factory;
    }

    /**
     * Declares the options.
     */
    protected function configure(): void
    {
        $this->setDescription('Convert the verified copy to the Open Source structure. Never touches the source.');
        $this->addOption('copy', null, InputOption::VALUE_REQUIRED, 'Database configuration file of the copy.');
        $this->addOption('open-source', null, InputOption::VALUE_REQUIRED, 'An installed Magento Open Source project.');
        $this->addOption('approve-removals', null, InputOption::VALUE_NONE, 'Approve what the preflight removes.');
        $this->addOption(
            'keep-newest',
            null,
            InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
            'A table where only the newest of duplicated rows is kept; the older ones are exported and removed.'
        );
        $liveAt = 'The moment (UTC) that decides which version is live. Default: now.';
        $this->addOption('live-at', null, InputOption::VALUE_REQUIRED, $liveAt);
        $own = 'YAML of your own tables that use row_id, in the form of config/database/staged_entities.yaml.';
        $this->addOption('definitions', null, InputOption::VALUE_REQUIRED, $own);
        $this->addOption('status', null, InputOption::VALUE_REQUIRED, 'Stage record of this migration.');
        $this->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Report folder.');
    }

    /**
     * Runs the conversion and reports the result as an exit code.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $say = fn (string $line) => $output->writeln($line);
        $progress = function (CheckResult $result) use ($output): void {
            $count = count($result->getFailures());
            $output->writeln(sprintf('%-16s %s', $result->getName(), $count === 0 ? 'passed' : "FAILED ($count)"));
        };

        try {
            $passed = $this->factory->execute(
                (string) $input->getOption('copy'),
                (string) $input->getOption('open-source'),
                (string) $input->getOption('status'),
                (bool) $input->getOption('approve-removals'),
                (array) $input->getOption('keep-newest'),
                (string) $input->getOption('output'),
                $say,
                $progress,
                (string) $input->getOption('live-at'),
                (string) $input->getOption('definitions')
            );
        } catch (AssessException | ConvertException | VerifyException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        } catch (\PDOException $exception) {
            // MySQL quotes row values in some errors.
            $hidden = 'Duplicate entry for key';
            $message = preg_replace("/Duplicate entry '.*?' for key/", $hidden, $exception->getMessage());
            $output->writeln('<error>A database statement failed: ' . $message . '</error>');

            return Command::FAILURE;
        }

        return $passed ? Command::SUCCESS : Command::FAILURE;
    }
}
