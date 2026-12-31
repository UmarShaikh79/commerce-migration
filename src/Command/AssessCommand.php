<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Exception\AssessException;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\ResourceModel\Assess\DatabaseReaderInterface;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\Service\Assess\AssessProjectService;
use CommerceMigration\Service\Assess\ReportWriter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate assess <project>
 */
class AssessCommand extends Command
{
    /** @var \CommerceMigration\Service\Assess\AssessProjectService */
    private AssessProjectService $assessProject;

    /** @var \CommerceMigration\Service\Assess\ReportWriter */
    private ReportWriter $reportWriter;

    /** @var \CommerceMigration\Mapper\Assess\DatabaseConfigLoader */
    private DatabaseConfigLoader $configLoader;

    /** @var \CommerceMigration\ResourceModel\ReaderFactory */
    private ReaderFactory $readerFactory;

    /** @var string */
    private string $workDir;

    public function __construct(
        AssessProjectService $assessProject,
        ReportWriter $reportWriter,
        DatabaseConfigLoader $configLoader,
        ReaderFactory $readerFactory,
        string $workDir
    ) {
        parent::__construct('assess');
        $this->assessProject = $assessProject;
        $this->reportWriter = $reportWriter;
        $this->configLoader = $configLoader;
        $this->readerFactory = $readerFactory;
        $this->workDir = $workDir;
    }

    protected function configure(): void
    {
        $this->setDescription('Read a Commerce project and report what a migration would face. Changes nothing.');
        $this->addArgument('project', InputArgument::REQUIRED, 'Folder that holds composer.json and composer.lock.');
        $this->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Report folder, outside the project.');
        $patches = 'An installed Open Source project; each hotfix is tried against it, changing nothing.';
        $this->addOption('target', null, InputOption::VALUE_REQUIRED, $patches);
        $this->addOption('db', null, InputOption::VALUE_REQUIRED, 'Database configuration file; read-only checks.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $project = (string) $input->getArgument('project');
        $target = (string) $input->getOption('output');
        if ($target === '') {
            $target = $this->workDir . '/assess-' . date('Ymd-His');
        }

        try {
            $reader = $this->reader((string) $input->getOption('db'));
            $open = (string) $input->getOption('target');
            if ($open !== '' && !is_dir($open)) {
                throw new AssessException('No project folder at ' . $open);
            }

            $assessment = $this->assessProject->execute($project, $reader, $open);
            $report = $this->reportWriter->execute($assessment, $project, $target);
        } catch (AssessException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        } catch (\PDOException $exception) {
            $output->writeln('<error>A database query failed: ' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $counts = [];
        foreach ($assessment->getFindings() as $finding) {
            $counts[] = $finding->getRuleId();
        }

        foreach (array_count_values($counts) as $ruleId => $count) {
            $output->writeln(sprintf('%5d  %s', $count, $ruleId));
        }

        $output->writeln('Report: ' . $report);

        return Command::SUCCESS;
    }

    private function reader(string $file): ?DatabaseReaderInterface
    {
        if ($file === '') {
            return null;
        }

        $config = $this->configLoader->load($file);

        return $this->readerFactory->create($config);
    }
}
