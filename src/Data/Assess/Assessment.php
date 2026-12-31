<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Assess;

use CommerceMigration\Data\AbstractData;

/**
 * The result of assessing one project.
 */
final class Assessment extends AbstractData
{
    private const FINDINGS = 'findings';
    private const UNCHECKED_PACKAGES = 'unchecked_packages';
    private const USAGE = 'usage';

    /**
     * @return AssessFinding[]|null
     */
    public function getFindings(): ?array
    {
        return $this->get(self::FINDINGS);
    }

    /**
     * @param AssessFinding[] $findings
     * @return self
     */
    public function setFindings(array $findings): self
    {
        $this->set(self::FINDINGS, $findings);

        return $this;
    }

    /**
     * @return Package[]|null
     */
    public function getUncheckedPackages(): ?array
    {
        return $this->get(self::UNCHECKED_PACKAGES);
    }

    /**
     * @param Package[] $uncheckedPackages
     * @return self
     */
    public function setUncheckedPackages(array $uncheckedPackages): self
    {
        $this->set(self::UNCHECKED_PACKAGES, $uncheckedPackages);

        return $this;
    }

    /**
     * @return UsageItem[]|null Null when no database was read.
     */
    public function getUsage(): ?array
    {
        return $this->get(self::USAGE);
    }

    /**
     * @param UsageItem[] $usage
     * @return self
     */
    public function setUsage(array $usage): self
    {
        $this->set(self::USAGE, $usage);

        return $this;
    }
}
