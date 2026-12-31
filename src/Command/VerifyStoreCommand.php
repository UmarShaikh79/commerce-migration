<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Mapper\Handover\HandoverMapper;
use CommerceMigration\Service\Handover\HandoverStore;
use CommerceMigration\Service\Handover\ResultQuestions;
use CommerceMigration\Exception\AssessException;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\ResourceModel\Store\StoreDatabase;
use CommerceMigration\Service\Store\AcceptedGaps;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Store\VerifyStoreService;
use CommerceMigration\Service\Upgrade\UpgradeCheck;
use CommerceMigration\Service\Verify\VerifiedStage;
use CommerceMigration\Service\Verify\VerifyReportWriter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate verify-store
 */
class VerifyStoreCommand extends Command
{
    private ReaderFactory $readerFactory;

    private DatabaseConfigLoader $configLoader;

    private VerifyStoreService $service;

    private UpgradeCheck $upgradeCheck;

    private VerifiedStage $verifiedStage;

    private VerifyReportWriter $reportWriter;

    private StageStore $stageStore;

    private string $toolDir;

    public function __construct(
        ReaderFactory $readerFactory,
        DatabaseConfigLoader $configLoader,
        VerifyStoreService $service,
        UpgradeCheck $upgradeCheck,
        VerifiedStage $verifiedStage,
        VerifyReportWriter $reportWriter,
        StageStore $stageStore,
        string $toolDir
    ) {
        parent::__construct('verify-store');
        $this->readerFactory = $readerFactory;
        $this->configLoader = $configLoader;
        $this->service = $service;
        $this->upgradeCheck = $upgradeCheck;
        $this->verifiedStage = $verifiedStage;
        $this->reportWriter = $reportWriter;
        $this->stageStore = $stageStore;
        $this->toolDir = $toolDir;
    }

    protected function configure(): void
    {
        $this->setDescription('Check the upgraded store: data, indexers, missing classes, extensions and pages.');
        $required = InputOption::VALUE_REQUIRED;
        $this->addOption('from', null, $required, 'Database configuration file of the converted copy.');
        $this->addOption('to', null, $required, 'Database configuration file of the upgraded database.');
        $this->addOption('project', null, $required, 'The Open Source project.');
        $this->addOption('original', null, $required, 'Database configuration file of the old store.', '');
        $this->addOption('old-project', null, $required, 'Code of the old store, only read.', '');
        $this->addOption('url', null, $required, 'Local address of the upgraded store.', '');
        $this->addOption('report-only', null, InputOption::VALUE_NONE, 'Check without recording the stage.');
        $this->addOption('status', null, $required, 'Stage record of this migration.');
        $this->addOption('accept', null, $required, 'File naming missing code a person accepts, with by and reason.', '');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $from = $this->configLoader->load((string) $input->getOption('from'));
            $to = $this->configLoader->load((string) $input->getOption('to'));
            $before = $this->readerFactory->createVerifier($from);
            $workDir = $this->toolDir . '/work/' . $from->getDatabase();
            $status = (string) ($input->getOption('status') ?: $workDir . '/status.yaml');
            $originalFile = (string) $input->getOption('original');
            $original = $originalFile === '' ? null
                : new StoreDatabase($this->readerFactory->createWriter($this->configLoader->load($originalFile)));

            $gaps = new AcceptedGaps();
            // Read before the stage starts, so a wrong file stops nothing half way.
            $accepted = $gaps->load((string) $input->getOption('accept'));
            $outputDir = $workDir . '/verify-store/' . date('Ymd-His');
            $work = function () use ($input, $output, $before, $to, $original, $gaps, $accepted, $outputDir): array {
                $after = $this->readerFactory->createVerifier($to);
                $results = array_merge($this->upgradeCheck->execute($before, $after, []), $this->service->execute(
                    new StoreDatabase($this->readerFactory->createWriter($to)),
                    (string) $input->getOption('project'),
                    $original,
                    (string) $input->getOption('old-project'),
                    (string) $input->getOption('url')
                ));
                $results = $gaps->apply($results, $accepted);
                foreach ($results as $result) {
                    $count = count($result->getFailures());
                    $state = $count === 0 ? 'passed' : "FAILED ($count)";
                    $output->writeln(sprintf('%-18s %s', $result->getName(), $state));
                    if ($result->getAccepted() !== []) {
                        $output->writeln('    ' . count($result->getAccepted()) . ' accepted, listed in the report');
                    }

                    foreach (array_slice($result->getFailures(), 0, 5) as $failure) {
                        $output->writeln('    ' . $failure);
                    }
                }

                (new HandoverStore(new HandoverMapper()))->replaceStep(
                    (string) ($input->getOption('status') ?: dirname($outputDir, 2) . '/status.yaml'),
                    'verify-store',
                    (new ResultQuestions())->execute('verify-store', $results, 'the acceptance file (--accept)')
                );
                $template = $gaps->writeTemplate($results, $outputDir);
                if ($template !== '') {
                    $output->writeln('To accept missing code, fill in ' . $template . ' and pass it as --accept.');
                }

                return $results;
            };
            if ($input->getOption('report-only')) {
                $results = $work();
                $output->writeln('Report: ' . $this->reportWriter->execute($results, $outputDir));

                return array_filter($results, static fn ($r): bool => $r->getFailures() !== []) === []
                    ? Command::SUCCESS
                    : Command::FAILURE;
            }

            $this->stageStore->assertMayStart($status, 'verify', $before->identity());
            $passed = $this->verifiedStage->execute('verify', $before->identity(), $status, $outputDir, $work);
        } catch (AssessException | VerifyException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        } catch (\PDOException $exception) {
            $output->writeln('<error>A database query failed (code ' . $exception->getCode() . ').</error>');

            return Command::FAILURE;
        }

        return $passed ? Command::SUCCESS : Command::FAILURE;
    }
}
