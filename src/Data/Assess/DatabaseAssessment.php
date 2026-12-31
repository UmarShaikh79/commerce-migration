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
 * The result of reading one database.
 */
final class DatabaseAssessment extends AbstractData
{
    private const FINDINGS = 'findings';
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
     * @return UsageItem[]|null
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
