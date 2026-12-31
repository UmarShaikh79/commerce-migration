<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess;

use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\ResourceModel\Assess\DatabaseReaderInterface;
use CommerceMigration\Service\Assess\Database\DatabaseAssessor;
use CommerceMigration\Service\Assess\Database\MissingMethodCheck;
use CommerceMigration\Service\Assess\Extension\ExtensionAssessor;
use CommerceMigration\Service\Assess\Custom\CustomCodeAssessor;
use CommerceMigration\Service\Assess\Dependency\DependencyAssessor;
use CommerceMigration\Service\Assess\Dependency\EditionBuilder;
use CommerceMigration\Service\Assess\Patch\PatchAssessor;
use CommerceMigration\Service\Assess\Patch\PatchTargetCheck;

/**
 * Assesses the packages, own code and patches of one project. Changes nothing in it.
 */
class AssessProjectService
{
    /** @var \CommerceMigration\Service\Assess\ProjectLoader */
    private ProjectLoader $projectLoader;

    /** @var \CommerceMigration\Service\Assess\Dependency\EditionBuilder */
    private EditionBuilder $editionBuilder;

    /** @var \CommerceMigration\Service\Assess\Dependency\DependencyAssessor */
    private DependencyAssessor $dependencyAssessor;

    /** @var \CommerceMigration\Service\Assess\Custom\CustomCodeAssessor */
    private CustomCodeAssessor $customCodeAssessor;

    /** @var \CommerceMigration\Service\Assess\Patch\PatchAssessor */
    private PatchAssessor $patchAssessor;

    /** @var \CommerceMigration\Service\Assess\Database\DatabaseAssessor */
    private DatabaseAssessor $databaseAssessor;
    private ExtensionAssessor $extensionAssessor;
    private PatchTargetCheck $patchTargetCheck;

    private VersionSupportCheck $versionSupportCheck;

    private CloudSettingsCheck $cloudSettingsCheck;
    private MissingMethodCheck $missingMethodCheck;

    public function __construct(
        ProjectLoader $projectLoader,
        EditionBuilder $editionBuilder,
        DependencyAssessor $dependencyAssessor,
        CustomCodeAssessor $customCodeAssessor,
        PatchAssessor $patchAssessor,
        DatabaseAssessor $databaseAssessor,
        ExtensionAssessor $extensionAssessor,
        PatchTargetCheck $patchTargetCheck,
        VersionSupportCheck $versionSupportCheck,
        CloudSettingsCheck $cloudSettingsCheck,
        MissingMethodCheck $missingMethodCheck
    ) {
        $this->projectLoader = $projectLoader;
        $this->editionBuilder = $editionBuilder;
        $this->dependencyAssessor = $dependencyAssessor;
        $this->customCodeAssessor = $customCodeAssessor;
        $this->patchAssessor = $patchAssessor;
        $this->databaseAssessor = $databaseAssessor;
        $this->extensionAssessor = $extensionAssessor;
        $this->patchTargetCheck = $patchTargetCheck;
        $this->versionSupportCheck = $versionSupportCheck;
        $this->cloudSettingsCheck = $cloudSettingsCheck;
        $this->missingMethodCheck = $missingMethodCheck;
    }

    /**
     * @param string $path
     * @param DatabaseReaderInterface|null $reader Null to assess the code only.
     * @return Assessment
     */
    public function execute(string $path, ?DatabaseReaderInterface $reader = null, string $target = ''): Assessment
    {
        $project = $this->projectLoader->execute($path);
        $edition = $this->editionBuilder->execute($project->getPackages());
        $assessment = $this->dependencyAssessor->execute($project->getPackages(), $edition);
        $custom = $this->customCodeAssessor->execute($project->getRoot(), $edition);
        $patches = $this->patchAssessor->execute($project->getPatches(), $edition);
        $cloud = array_filter(
            $project->getPackages(),
            static fn ($package): bool => preg_match('#^magento/(magento-cloud-|ece-tools)#', (string) $package->getName()) === 1
        );
        $extensions = $this->extensionAssessor->execute(
            $project->getRoot(),
            (array) $assessment->getUncheckedPackages(),
            $cloud
        );
        $settings = $this->cloudSettingsCheck->execute($project->getRoot());
        $findings = array_merge($assessment->getFindings(), $custom, $patches, $extensions, $settings);
        if ($target !== '') {
            $checked = $this->patchTargetCheck->execute($project->getRoot(), $target, $patches);
            $findings = array_merge($findings, $checked);
            $findings = array_merge($findings, $this->versionSupportCheck->execute($project->getRoot(), $target));
        }
        $assessment->setFindings($findings);
        if ($reader === null) {
            return $assessment;
        }

        $database = $this->databaseAssessor->execute($reader, time());
        $assessment->setFindings(array_merge($findings, $database->getFindings()));
        $assessment->setUsage($database->getUsage());
        if ($target !== '') {
            $missing = $this->missingMethodCheck->execute($target, $database->getUsage());
            $assessment->setFindings(array_merge($assessment->getFindings(), $missing));
        }

        return $assessment;
    }
}
