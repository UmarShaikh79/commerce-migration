<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Data\Assess\DatabaseConfig;
use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\Exception\AssessException;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Verify\VerifiedStage;
use CommerceMigration\Service\Verify\VerifyCopyService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate verify
 */
class VerifyCommand extends Command
{
    /** @var \CommerceMigration\Service\Verify\VerifyCopyService */
    private VerifyCopyService $verifyCopy;

    /** @var \CommerceMigration\Service\Stage\StageStore */
    private StageStore $stageStore;

    /** @var \CommerceMigration\Service\Verify\VerifiedStage */
    private VerifiedStage $verifiedStage;

    /** @var \CommerceMigration\Service\DatabaseConfigLoader */
    private DatabaseConfigLoader $configLoader;

    /** @var \CommerceMigration\ResourceModel\ReaderFactory */
    private ReaderFactory $readerFactory;

    /** @var string */
    private string $workDir;

    public function __construct(
        VerifyCopyService $verifyCopy,
        StageStore $stageStore,
        VerifiedStage $verifiedStage,
        DatabaseConfigLoader $configLoader,
        ReaderFactory $readerFactory,
        string $workDir
    ) {
        parent::__construct('verify');
        $this->verifyCopy = $verifyCopy;
        $this->stageStore = $stageStore;
        $this->verifiedStage = $verifiedStage;
        $this->configLoader = $configLoader;
        $this->readerFactory = $readerFactory;
        $this->workDir = $workDir;
    }

    protected function configure(): void
    {
        $this->setDescription('Compare a database copy with its source, in six layers. Changes neither.');
        $this->addOption('source', null, InputOption::VALUE_REQUIRED, 'Database configuration file of the source.');
        $this->addOption('copy', null, InputOption::VALUE_REQUIRED, 'Database configuration file of the copy.');
        $this->addOption(
            'accept-non-unique',
            null,
            InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
            'A key you made non-unique in the copy, as table.index.'
        );
        $this->addOption('status', null, InputOption::VALUE_REQUIRED, 'Stage record of this migration.');
        $this->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Report folder.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $target = (string) $input->getOption('output');
        if ($target === '') {
            $target = $this->workDir . '/verify-' . date('Ymd-His');
        }

        try {
            $source = $this->reader((string) $input->getOption('source'), 'source');
            $copyConfig = $this->config((string) $input->getOption('copy'), 'copy');
            $copy = $this->readerFactory->createVerifier($copyConfig);
            $status = (string) $input->getOption('status');
            if ($status === '') {
                $status = $this->workDir . '/' . $copyConfig->getDatabase() . '/status.yaml';
            }

            $accepted = (array) $input->getOption('accept-non-unique');
            $progress = fn (CheckResult $result) => $output->writeln($this->line($result));
            if (isset($this->stageStore->read($status)['convert'])) {
                throw new VerifyException('This copy has been converted, so it no longer matches its source.');
            }

            $work = fn (): array => $this->verifyCopy->execute($source, $copy, $accepted, $progress);
            $passed = $this->verifiedStage->execute('copy', $copy->identity(), $status, $target, $work);
        } catch (AssessException | VerifyException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        } catch (\PDOException $exception) {
            $output->writeln('<error>A database query failed (code ' . $exception->getCode() . ').</error>');

            return Command::FAILURE;
        }

        $output->writeln('Report: ' . $target . '/report.md');
        $output->writeln('Stage record: ' . $status);

        return $passed ? Command::SUCCESS : Command::FAILURE;
    }

    private function reader(string $file, string $side): VerifyReaderInterface
    {
        $config = $this->config($file, $side);

        return $this->readerFactory->createVerifier($config);
    }

    private function config(string $file, string $side): DatabaseConfig
    {
        if ($file === '') {
            throw new VerifyException('Give --' . $side . ' a database configuration file.');
        }

        return $this->configLoader->load($file);
    }

    private function line(CheckResult $result): string
    {
        $failures = count($result->getFailures());
        $state = $failures === 0 ? 'passed' : 'FAILED (' . $failures . ')';

        return sprintf('%-16s %-14s %d source problems', $result->getName(), $state, count($result->getWarnings()));
    }
}
