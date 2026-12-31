<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Verify;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\Service\Stage\StageLock;
use CommerceMigration\Service\Stage\StageStore;

/**
 * The only way a stage becomes done: its verification runs and every layer passes.
 */
class VerifiedStage
{
    /** @var \CommerceMigration\Service\Verify\VerifyReportWriter */
    private VerifyReportWriter $reportWriter;

    /** @var \CommerceMigration\Service\Stage\StageStore */
    private StageStore $stageStore;

    /**
     * Takes what the class works with.
     */
    public function __construct(VerifyReportWriter $reportWriter, StageStore $stageStore)
    {
        $this->reportWriter = $reportWriter;
        $this->stageStore = $stageStore;
    }

    /**
     * @param string $stage
     * @param string $database Server and database the stage works on.
     * @param string $statusFile
     * @param string $outputDir
     * @param callable $work Does the stage and returns its CheckResult[].
     * @return bool True when the stage is done.
     */
    public function execute(
        string $stage,
        string $database,
        string $statusFile,
        string $outputDir,
        callable $work
    ): bool {
        $lock = (new StageLock())->acquire($statusFile);
        $this->stageStore->record($statusFile, $stage, StageStore::RUNNING, $database);

        // A crash in here leaves the stage "running", which the gate does not accept.
        $checks = $work();
        $report = $this->reportWriter->execute($checks, $outputDir);
        $failed = array_filter($checks, fn (CheckResult $check): bool => $check->getFailures() !== []);
        $state = $failed === [] ? StageStore::DONE : StageStore::FAILED;
        $this->stageStore->record($statusFile, $stage, $state, $database, $report);

        fclose($lock);

        return $failed === [];
    }
}
