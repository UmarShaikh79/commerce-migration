<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess;

use CommerceMigration\Command\AssessCommand;
use CommerceMigration\Mapper\Assess\DatabaseConfigMapper;
use CommerceMigration\Mapper\Assess\UsageItemMapper;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\OutputGuard;
use CommerceMigration\Service\Assess\Database\DatabaseAssessor;
use CommerceMigration\Mapper\Assess\AssessRuleMapper;
use CommerceMigration\Mapper\Assess\FindingRowMapper;
use CommerceMigration\Mapper\Assess\PackageMapper;
use CommerceMigration\Service\Assess\Custom\CustomCodeAssessor;
use CommerceMigration\Service\Assess\Dependency\B2bClassifier;
use CommerceMigration\Service\Assess\Dependency\BlockedVendorClassifier;
use CommerceMigration\Service\Assess\Dependency\CommerceClassifier;
use CommerceMigration\Service\Assess\Database\MissingMethodCheck;
use CommerceMigration\Service\Assess\Dependency\DependencyAssessor;
use CommerceMigration\Service\Assess\Extension\ExtensionAssessor;
use CommerceMigration\Service\Assess\Dependency\EditionBuilder;
use CommerceMigration\Service\Assess\Dependency\LocalPackageClassifier;
use CommerceMigration\Service\Assess\Dependency\NameListClassifier;
use CommerceMigration\Service\Assess\Dependency\RemovedBaseClassifier;
use CommerceMigration\Service\Assess\Dependency\UnknownMagentoClassifier;
use CommerceMigration\Service\Assess\Patch\PatchAssessor;
use CommerceMigration\Service\Assess\Patch\PatchTargetCheck;
use Symfony\Component\Yaml\Yaml;

/**
 * Wires the assess command.
 */
class AssessFactory
{
    private const EDITION_PACKAGES = [
        'magento/product-enterprise-edition',
        'magento/product-community-edition',
        'magento/magento-cloud-metapackage',
        'magento/magento2-ee-base',
    ];

    private const CLOUD_PACKAGES = [
        'magento/ece-tools',
        'magento/magento-cloud-components',
        'magento/magento-cloud-docker',
        'magento/magento-cloud-patches',
        'magento/quality-patches',
    ];

    private const B2B_PACKAGES = ['magento/extension-b2b', 'magento/magento2-b2b-base'];

    /**
     * @param string $toolDir
     * @return AssessCommand
     */
    public function createCommand(string $toolDir): AssessCommand
    {
        $assessProject = $this->createService($toolDir);
        $ruleMapper = new AssessRuleMapper();
        $catalogue = new RuleCatalogue($ruleMapper, $toolDir . '/rules');
        $rowMapper = new FindingRowMapper();
        $outputGuard = new OutputGuard();
        $reportWriter = new ReportWriter($catalogue, $rowMapper, $outputGuard);
        $configMapper = new DatabaseConfigMapper();
        $configLoader = new DatabaseConfigLoader($configMapper);
        $readerFactory = new ReaderFactory();
        $command = new AssessCommand(
            $assessProject,
            $reportWriter,
            $configLoader,
            $readerFactory,
            $toolDir . '/work'
        );

        return $command;
    }

    /**
     * @param string $toolDir
     * @return AssessProjectService
     */
    public function createService(string $toolDir): AssessProjectService
    {
        $ruleMapper = new AssessRuleMapper();
        $catalogue = new RuleCatalogue($ruleMapper, $toolDir . '/rules');
        $files = new ProjectFiles();
        $packageMapper = new PackageMapper();
        $projectLoader = new ProjectLoader($files, $packageMapper);
        $targetPackages = (array) Yaml::parseFile($toolDir . '/config/target/community-2.4.9.yaml');
        $editionBuilder = new EditionBuilder($targetPackages);
        $findingFactory = new FindingFactory($catalogue);
        $classifiers = $this->classifiers($findingFactory);
        $dependencyAssessor = new DependencyAssessor($classifiers);
        $customCodeAssessor = new CustomCodeAssessor($files, $findingFactory);
        $patchAssessor = new PatchAssessor($findingFactory);
        $usageMapper = new UsageItemMapper();
        $componentsFile = $toolDir . '/docs/components.yaml';
        $databaseAssessor = new DatabaseAssessor($findingFactory, $usageMapper, $componentsFile);
        $assessProject = new AssessProjectService(
            $projectLoader,
            $editionBuilder,
            $dependencyAssessor,
            $customCodeAssessor,
            $patchAssessor,
            $databaseAssessor,
            new ExtensionAssessor($files, $findingFactory),
            new PatchTargetCheck($findingFactory),
            new VersionSupportCheck($findingFactory),
            new CloudSettingsCheck($findingFactory),
            new MissingMethodCheck($findingFactory)
        );
        return $assessProject;
    }

    /**
     * @return \CommerceMigration\Service\Assess\Dependency\PackageClassifierInterface[] In order of priority.
     */
    private function classifiers(FindingFactory $findingFactory): array
    {
        $edition = new NameListClassifier($findingFactory, 'dependencies.edition.replace', self::EDITION_PACKAGES);
        $cloud = new NameListClassifier($findingFactory, 'dependencies.cloud.remove', self::CLOUD_PACKAGES);
        $b2bBase = new NameListClassifier($findingFactory, 'dependencies.b2b.replace', self::B2B_PACKAGES);
        $local = new LocalPackageClassifier($findingFactory);
        $b2b = new B2bClassifier($findingFactory);
        $commerce = new CommerceClassifier($findingFactory);
        $removed = new RemovedBaseClassifier($findingFactory);
        $unknown = new UnknownMagentoClassifier($findingFactory);
        $blocked = new BlockedVendorClassifier($findingFactory);

        return [$edition, $cloud, $b2bBase, $local, $b2b, $commerce, $removed, $unknown, $blocked];
    }
}
