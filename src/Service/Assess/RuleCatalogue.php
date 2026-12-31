<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess;

use CommerceMigration\Data\Assess\AssessRule;
use CommerceMigration\Exception\RuleException;
use CommerceMigration\Mapper\Assess\AssessRuleMapper;
use Symfony\Component\Yaml\Yaml;

/**
 * The assessment rules found in the assessment folders of rules/.
 */
class RuleCatalogue
{
    private const AREAS = [
        'commerce',
        'database',
        'dependencies',
        'custom',
        'extensions',
        'settings',
        'payment',
        'shipping',
        'security',
        'integrations',
    ];

    /** @var \CommerceMigration\Mapper\Assess\AssessRuleMapper */
    private AssessRuleMapper $ruleMapper;

    /** @var string */
    private string $rulesDir;

    /** @var array<string, AssessRule> */
    private array $rules = [];

    public function __construct(AssessRuleMapper $ruleMapper, string $rulesDir)
    {
        $this->ruleMapper = $ruleMapper;
        $this->rulesDir = $rulesDir;
    }

    /**
     * @param string $id
     * @return AssessRule
     */
    public function get(string $id): AssessRule
    {
        $this->load();
        if (!isset($this->rules[$id])) {
            throw new RuleException('No rule with id ' . $id);
        }

        return $this->rules[$id];
    }

    private function load(): void
    {
        if ($this->rules !== []) {
            return;
        }

        foreach (self::AREAS as $area) {
            $this->loadArea($area);
        }
    }

    private function loadArea(string $area): void
    {
        $paths = glob($this->rulesDir . '/' . $area . '/*.yaml') ?: [];
        foreach ($paths as $path) {
            $rule = $this->ruleMapper->map((array) Yaml::parseFile($path));
            $this->rules[$rule->getId()] = $rule;
        }
    }
}
