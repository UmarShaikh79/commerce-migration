<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit;

use CommerceMigration\Mapper\Assess\AssessRuleMapper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * The rule files and the design pages have to agree.
 */
class RulesTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    public function testEveryRuleOnAPageHasAFileWithTheSameClass(): void
    {
        $rules = $this->rules();
        foreach ($this->pageRules() as $id => $class) {
            self::assertArrayHasKey($id, $rules, 'No rule file for ' . $id);
            self::assertSame($class, $rules[$id]->getFindingClass(), $id);
        }

        self::assertSame([], array_diff(array_keys($rules), array_keys($this->pageRules())), 'Rules on no page');
    }

    public function testComponentStatusFollowsItsPage(): void
    {
        foreach ($this->components() as $component) {
            if (!isset($component['page'])) {
                self::assertSame('to_build', $component['status'], $component['id'] . ' has no design page');
                continue;
            }

            $expected = $this->isApproved($component['page']) ? ['page_approved', 'built', 'verified'] : ['page_draft'];
            self::assertContains($component['status'], $expected, $component['id']);
        }
    }

    public function testNoRuleCallsAStartedComponentNotBuilt(): void
    {
        $rules = $this->rules();
        foreach ($this->components() as $component) {
            if (!isset($component['page'])) {
                continue;
            }

            $stale = 'Component ' . $component['order'] . ' not built';
            foreach ($rules as $id => $rule) {
                self::assertStringNotContainsString($stale, (string) $rule->getGap(), $id);
            }
        }
    }

    private function isApproved(string $page): bool
    {
        $paths = glob(self::ROOT . '/docs/areas/' . $page . '-*.md') ?: [];
        self::assertCount(1, $paths, 'Page ' . $page);

        return str_contains((string) file_get_contents($paths[0]), 'Status: **approved**');
    }

    /**
     * @return array[]
     */
    private function components(): array
    {
        return Yaml::parseFile(self::ROOT . '/docs/components.yaml')['components'];
    }

    /**
     * @return array<string, \CommerceMigration\Data\Assess\AssessRule>
     */
    private function rules(): array
    {
        $mapper = new AssessRuleMapper();
        $rules = [];
        foreach (glob(self::ROOT . '/rules/*/*.yaml') ?: [] as $path) {
            // Code rules drive the model and have their own format.
            if (basename(dirname($path)) === 'code') {
                continue;
            }

            $rule = $mapper->map((array) Yaml::parseFile($path));
            self::assertArrayNotHasKey($rule->getId(), $rules, 'Two files for ' . $rule->getId());
            $rules[$rule->getId()] = $rule;
        }

        return $rules;
    }

    /**
     * @return array<string, string> Rule id => class, read from the rule tables of the area pages.
     */
    private function pageRules(): array
    {
        $found = [];
        foreach (glob(self::ROOT . '/docs/areas/*.md') ?: [] as $path) {
            $header = [];
            foreach (file($path) ?: [] as $line) {
                if (!str_starts_with($line, '|')) {
                    $header = [];
                    continue;
                }

                $cells = array_map('trim', explode('|', trim(trim($line), '|')));
                if ($header === []) {
                    $header = $cells;
                    continue;
                }

                $found += $this->pageRule($header, $cells);
            }
        }

        return $found;
    }

    /**
     * @param string[] $header
     * @param string[] $cells
     * @return array<string, string>
     */
    private function pageRule(array $header, array $cells): array
    {
        if (!in_array('Rule', $header, true) || count($header) !== count($cells)) {
            return [];
        }

        $row = array_combine($header, $cells);
        if (preg_match('/^`([a-z0-9_]+(?:\.[a-z0-9_]+)+)`$/', $row['Rule'], $match) !== 1) {
            return [];
        }

        // A table without a class column, the test copy rules, is done by the script.
        preg_match('/(automatic|ai_assisted|decision|unsupported)/', $row['Class'] ?? 'automatic', $class);

        return [$match[1] => $class[1]];
    }
}
