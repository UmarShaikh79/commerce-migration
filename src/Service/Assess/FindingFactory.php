<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess;

use CommerceMigration\Data\Assess\AssessFinding;

/**
 * Creates findings, taking the class from the rule.
 */
class FindingFactory
{
    /** @var \CommerceMigration\Service\Assess\RuleCatalogue */
    private RuleCatalogue $catalogue;

    public function __construct(RuleCatalogue $catalogue)
    {
        $this->catalogue = $catalogue;
    }

    /**
     * @param string $ruleId
     * @param string $subject
     * @param string $detail
     * @param string[] $locations
     * @return AssessFinding
     */
    public function create(string $ruleId, string $subject, string $detail = '', array $locations = []): AssessFinding
    {
        $rule = $this->catalogue->get($ruleId);

        $finding = new AssessFinding();
        $finding->setRuleId($ruleId);
        $finding->setFindingClass($rule->getFindingClass());
        $finding->setSubject($subject);
        $finding->setDetail($detail);
        $finding->setLocations($locations);

        return $finding;
    }
}
