<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Rule;

use CommerceMigration\Data\Rule;
use CommerceMigration\Exception\RuleException;
use CommerceMigration\Mapper\RuleMapper;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads YAML rule files.
 */
class RuleLoader
{
    /** @var \CommerceMigration\Mapper\RuleMapper */
    private RuleMapper $ruleMapper;

    public function __construct(RuleMapper $ruleMapper)
    {
        $this->ruleMapper = $ruleMapper;
    }

    public function load(string $path): Rule
    {
        if (!is_file($path)) {
            throw new RuleException('Rule file not found: ' . $path);
        }

        $row = Yaml::parseFile($path);
        if (!is_array($row)) {
            throw new RuleException('Rule file is not a map: ' . $path);
        }

        return $this->ruleMapper->map($row);
    }
}
