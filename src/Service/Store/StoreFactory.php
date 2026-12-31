<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Store;

use CommerceMigration\Command\ComponentsCommand;
use CommerceMigration\Command\ReadyCommand;
use CommerceMigration\Command\ReplayCommand;
use CommerceMigration\Command\VerifyStoreCommand;
use CommerceMigration\Mapper\Assess\DatabaseConfigMapper;
use CommerceMigration\Mapper\Component\ComponentMapper;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\Service\Component\ComponentCheck;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\Replay\ReplayHistory;
use CommerceMigration\Service\Replay\ReplayPlanValidator;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Upgrade\UpgradeCheck;
use CommerceMigration\Service\Verify\VerifiedStage;
use CommerceMigration\Service\Verify\VerifyReportWriter;
use CommerceMigration\Validator\AcceptanceValidator;
use Symfony\Component\Console\Command\Command;

/**
 * Builds the commands that come after the upgrade.
 */
class StoreFactory
{
    /**
     * @param string $toolDir
     * @return Command[]
     */
    public function createCommands(string $toolDir): array
    {
        $readers = new ReaderFactory();
        $configLoader = new DatabaseConfigLoader(new DatabaseConfigMapper());
        $stageStore = new StageStore();
        $reportWriter = new VerifyReportWriter();
        $verifiedStage = new VerifiedStage($reportWriter, $stageStore);
        $verifyStore = new VerifyStoreService(
            new ContentClassReader(),
            new ProjectClassFinder(PHP_BINARY, $toolDir . '/resources/find_missing_classes.php'),
            new ExtensionReader(),
            new PageFetcher()
        );

        return [
            new ComponentsCommand(
                $readers,
                $configLoader,
                new ComponentMapper(),
                new AcceptanceValidator(),
                new ComponentCheck(),
                $verifiedStage,
                $stageStore,
                $toolDir
            ),
            new VerifyStoreCommand(
                $readers,
                $configLoader,
                $verifyStore,
                new UpgradeCheck(),
                $verifiedStage,
                $reportWriter,
                $stageStore,
                $toolDir
            ),
            new ReplayCommand(new ReplayPlanValidator(), new ReplayHistory(), $stageStore, $toolDir),
            new ReadyCommand($stageStore),
        ];
    }
}
