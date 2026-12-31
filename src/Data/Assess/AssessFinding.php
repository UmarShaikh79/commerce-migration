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
 * Something a rule matched.
 */
final class AssessFinding extends AbstractData
{
    private const RULE_ID = 'rule_id';
    private const FINDING_CLASS = 'finding_class';
    private const SUBJECT = 'subject';
    private const DETAIL = 'detail';
    private const LOCATIONS = 'locations';

    /**
     * @return string|null
     */
    public function getRuleId(): ?string
    {
        return $this->get(self::RULE_ID);
    }

    /**
     * @param string $ruleId
     * @return self
     */
    public function setRuleId(string $ruleId): self
    {
        $this->set(self::RULE_ID, $ruleId);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getFindingClass(): ?string
    {
        return $this->get(self::FINDING_CLASS);
    }

    /**
     * @param string $findingClass
     * @return self
     */
    public function setFindingClass(string $findingClass): self
    {
        $this->set(self::FINDING_CLASS, $findingClass);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getSubject(): ?string
    {
        return $this->get(self::SUBJECT);
    }

    /**
     * @param string $subject
     * @return self
     */
    public function setSubject(string $subject): self
    {
        $this->set(self::SUBJECT, $subject);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDetail(): ?string
    {
        return $this->get(self::DETAIL);
    }

    /**
     * @param string $detail
     * @return self
     */
    public function setDetail(string $detail): self
    {
        $this->set(self::DETAIL, $detail);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getLocations(): ?array
    {
        return $this->get(self::LOCATIONS);
    }

    /**
     * @param string[] $locations
     * @return self
     */
    public function setLocations(array $locations): self
    {
        $this->set(self::LOCATIONS, $locations);

        return $this;
    }
}
