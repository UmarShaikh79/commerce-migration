<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess\Patch;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Data\Assess\Edition;
use CommerceMigration\Data\Assess\PatchDeclaration;
use CommerceMigration\Service\Assess\FindingFactory;

/**
 * Classifies patches by what they change.
 */
class PatchAssessor
{
    /** @var \CommerceMigration\Service\Assess\FindingFactory */
    private FindingFactory $findingFactory;

    public function __construct(FindingFactory $findingFactory)
    {
        $this->findingFactory = $findingFactory;
    }

    /**
     * @param PatchDeclaration[] $patches
     * @param Edition $edition
     * @return AssessFinding[]
     */
    public function execute(array $patches, Edition $edition): array
    {
        $findings = [];
        foreach ($patches as $patch) {
            $kind = $this->kind($patch->getTargets(), $edition);
            $targets = implode(', ', $patch->getTargets());
            $findings[] = $this->findingFactory->create('security.patch.' . $kind, $patch->getSource(), $targets);
            if (str_starts_with((string) $patch->getSource(), 'm2-hotfixes')) {
                $findings[] = $this->findingFactory->create('dependencies.hotfix.drop', $patch->getSource(), $targets);
            }
        }

        return $findings;
    }

    /**
     * @param string[] $targets
     * @param Edition $edition
     * @return string Unknown unless every changed file is of one kind.
     */
    private function kind(array $targets, Edition $edition): string
    {
        $kinds = [];
        foreach ($targets as $target) {
            $kinds[] = $this->targetKind($target, $edition);
        }

        $kinds = array_values(array_unique($kinds));

        return count($kinds) === 1 ? $kinds[0] : 'unknown';
    }

    private function targetKind(string $target, Edition $edition): string
    {
        if (str_starts_with($target, 'app/')) {
            return 'own';
        }

        if (preg_match('#^vendor/([^/]+/[^/]+)/#', $target, $match) !== 1) {
            return 'unknown';
        }

        if (preg_match('#^magento/(magento-cloud-|ece-tools)#', $match[1]) === 1) {
            return 'cloud';
        }

        $commerce = array_merge($edition->getCommercePackages(), $edition->getB2bPackages());
        if (in_array($match[1], $commerce, true)) {
            return 'commerce';
        }

        return str_starts_with($match[1], 'magento/') ? 'unknown' : 'vendor';
    }
}
