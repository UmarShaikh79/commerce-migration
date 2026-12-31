<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\Mapper\Handover\HandoverMapper;
use CommerceMigration\Service\Handover\HandoverStore;
use CommerceMigration\Command\UpgradeCommand;
use CommerceMigration\Mapper\Assess\DatabaseConfigMapper;
use CommerceMigration\Mapper\Convert\TableKeyMapper;
use CommerceMigration\ResourceModel\Copy\MysqlCopyTarget;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\Service\Convert\OpenSourceSchema;
use CommerceMigration\Service\Copy\DumpFilter;
use CommerceMigration\Service\Copy\DumpTransfer;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\Safety\SafetyFactory;
use CommerceMigration\Service\Store\ProjectClassFinder;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Upgrade\Module\AdminRoleLimitsModule;
use CommerceMigration\Service\Upgrade\Module\CategoryPermissionsModule;
use CommerceMigration\Service\Upgrade\Module\CompanyCreditModule;
use CommerceMigration\Service\Upgrade\Module\CompanyModule;
use CommerceMigration\Service\Upgrade\Module\CompanySettingsLoader;
use CommerceMigration\Service\Upgrade\Module\CustomerAttributesModule;
use CommerceMigration\Service\Upgrade\Module\CustomerSegmentsModule;
use CommerceMigration\Service\Upgrade\Module\DynamicBlocksModule;
use CommerceMigration\Service\Upgrade\Module\GiftCardModule;
use CommerceMigration\Service\Upgrade\Module\MultipleWishlistModule;
use CommerceMigration\Service\Upgrade\Module\NegotiableQuoteModule;
use CommerceMigration\Service\Upgrade\Module\PurchaseOrderModule;
use CommerceMigration\Service\Upgrade\Module\RequisitionListModule;
use CommerceMigration\Service\Upgrade\Module\CmsHierarchyModule;
use CommerceMigration\Service\Upgrade\Module\ScheduledContentModule;
use CommerceMigration\Service\Upgrade\Module\CatalogEventsModule;
use CommerceMigration\Service\Upgrade\Module\GiftRegistryModule;
use CommerceMigration\Service\Upgrade\Module\GiftWrappingModule;
use CommerceMigration\Service\Upgrade\Module\InvitationsModule;
use CommerceMigration\Service\Upgrade\Module\RemindersModule;
use CommerceMigration\Service\Upgrade\Module\AdminLogModule;
use CommerceMigration\Service\Upgrade\Module\OrderArchiveModule;
use CommerceMigration\Service\Upgrade\Module\CategoryRulesModule;
use CommerceMigration\Service\Upgrade\Module\ScheduledJobsModule;
use CommerceMigration\Service\Upgrade\Module\ReturnsModule;
use CommerceMigration\Service\Upgrade\Module\RewardPointsModule;
use CommerceMigration\Service\Upgrade\Module\SharedCatalogModule;
use CommerceMigration\Service\Upgrade\Module\StoreCreditModule;
use CommerceMigration\Service\Upgrade\Module\TargetRulesModule;
use CommerceMigration\Service\Upgrade\Module\UnlinkedWebsiteModule;
use CommerceMigration\Service\Verify\DataCheck;
use CommerceMigration\Service\Verify\VerifiedStage;
use CommerceMigration\Service\Verify\VerifyReportWriter;
use Symfony\Component\Yaml\Yaml;

/**
 * Builds the upgrade command.
 */
class UpgradeFactory
{
    /**
     * @param string $toolDir
     * @return UpgradeCommand
     */
    public function createCommand(string $toolDir): UpgradeCommand
    {
        $stageStore = new StageStore();
        $service = new UpgradeDatabaseService(
            new ReaderFactory(),
            new MysqlCopyTarget(),
            new DumpTransfer(new DumpFilter()),
            new DataCheck(),
            new MagentoProject(PHP_BINARY),
            new DryRunReader(),
            new UpgradeCheck(),
            new VerifiedStage(new VerifyReportWriter(), $stageStore),
            $stageStore,
            new KeyPreparer(),
            new OpenSourceSchema(new TableKeyMapper()),
            new SettingPreparer(Yaml::parseFile($toolDir . '/config/database/upgrade_empty_values.yaml')),
            new AclRemapper(Yaml::parseFile($toolDir . '/config/acl_map.yaml')),
            $toolDir . '/magento',
            [
                new UnlinkedWebsiteModule(),
                new CompanyModule(new CompanySettingsLoader()),
                new CompanyCreditModule(),
                new CustomerAttributesModule(),
                new GiftCardModule(),
                new RequisitionListModule(),
                new RewardPointsModule(),
                new StoreCreditModule(),
                new MultipleWishlistModule(),
                new AdminRoleLimitsModule(),
                new SharedCatalogModule(),
                new CategoryPermissionsModule(),
                new PurchaseOrderModule(),
                new NegotiableQuoteModule(),
                new CustomerSegmentsModule(),
                new TargetRulesModule(),
                new DynamicBlocksModule(),
                new ReturnsModule(),
                new ScheduledJobsModule(),
                new CategoryRulesModule(),
                new OrderArchiveModule(),
                new AdminLogModule(),
                new RemindersModule(),
                new InvitationsModule(),
                new GiftWrappingModule(),
                new GiftRegistryModule(),
                new CatalogEventsModule(),
                new ScheduledContentModule(),
                new CmsHierarchyModule(),
            ],
            (new SafetyFactory())->create($toolDir),
            new AttributeClassCleaner(
                new ProjectClassFinder(PHP_BINARY, $toolDir . '/resources/find_missing_classes.php')
            ),
            new ClassPlaceReporter(
                new ProjectClassFinder(PHP_BINARY, $toolDir . '/resources/find_missing_classes.php')
            ),
            new HandoverStore(new HandoverMapper())
        );

        return new UpgradeCommand($service, new DatabaseConfigLoader(new DatabaseConfigMapper()), $toolDir . '/work');
    }
}
