<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Verify;

use CommerceMigration\Command\CopyCommand;
use CommerceMigration\Command\VerifyCommand;
use CommerceMigration\ResourceModel\Copy\MysqlCopyTarget;
use CommerceMigration\Service\Copy\CopyDatabaseService;
use CommerceMigration\Service\Copy\DumpFilter;
use CommerceMigration\Service\Copy\DumpTransfer;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Mapper\Assess\DatabaseConfigMapper;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\Service\DatabaseConfigLoader;

/**
 * Builds the verify and copy commands.
 */
class VerifyFactory
{
    /**
     * @param string $toolDir
     * @return VerifyCommand
     */
    public function createCommand(string $toolDir): VerifyCommand
    {
        $verifiedStage = $this->createVerifiedStage();
        $configLoader = $this->createConfigLoader();
        $readerFactory = new ReaderFactory();
        $command = new VerifyCommand(
            $this->createVerifyCopy(),
            new StageStore(),
            $verifiedStage,
            $configLoader,
            $readerFactory,
            $toolDir . '/work'
        );

        return $command;
    }

    /**
     * @param string $toolDir
     * @return CopyCommand
     */
    public function createCopyCommand(string $toolDir): CopyCommand
    {
        $configLoader = $this->createConfigLoader();
        $readerFactory = new ReaderFactory();
        $copyTarget = new MysqlCopyTarget();
        $filter = new DumpFilter();
        $transfer = new DumpTransfer($filter);
        $verifiedStage = $this->createVerifiedStage();
        $stageStore = new StageStore();
        $workDir = $toolDir . '/work';
        $copyDatabase = new CopyDatabaseService(
            $configLoader,
            $readerFactory,
            $copyTarget,
            $transfer,
            $verifiedStage,
            $stageStore,
            $this->createVerifyCopy(),
            $workDir
        );
        $command = new CopyCommand($copyDatabase, $workDir);

        return $command;
    }

    private function createConfigLoader(): DatabaseConfigLoader
    {
        $configMapper = new DatabaseConfigMapper();
        $configLoader = new DatabaseConfigLoader($configMapper);

        return $configLoader;
    }

    private function createVerifyCopy(): VerifyCopyService
    {
        $structureCheck = new StructureCheck();
        $dataCheck = new DataCheck();
        $healthCheck = new HealthCheck();
        $relationCheck = new RelationCheck();
        $uniqueKeyCheck = new UniqueKeyCheck();
        $totalsCheck = new TotalsCheck();
        $checks = [$structureCheck, $dataCheck, $healthCheck, $relationCheck, $uniqueKeyCheck, $totalsCheck];
        $verifyCopy = new VerifyCopyService($checks);

        return $verifyCopy;
    }

    private function createVerifiedStage(): VerifiedStage
    {
        $reportWriter = new VerifyReportWriter();
        $stageStore = new StageStore();
        $verifiedStage = new VerifiedStage($reportWriter, $stageStore);

        return $verifiedStage;
    }
}
