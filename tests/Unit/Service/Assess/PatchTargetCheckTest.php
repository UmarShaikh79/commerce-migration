<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Assess;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Mapper\Assess\AssessRuleMapper;
use CommerceMigration\Service\Assess\FindingFactory;
use CommerceMigration\Service\Assess\Patch\PatchTargetCheck;
use CommerceMigration\Service\Assess\RuleCatalogue;
use PHPUnit\Framework\TestCase;

/**
 * A hotfix is in the target, missing from it, or no longer fits it.
 */
final class PatchTargetCheckTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/target-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/hotfixes', 0700, true);
        file_put_contents($this->root . '/code.php', "one\nfixed\nthree\n");
        $this->patch('in', 'broken', 'fixed');
        $this->patch('out', 'fixed', 'better');
        $this->patch('other', 'unrelated', 'x');
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_merge(glob($this->root . '/hotfixes/*'), [$this->root . '/code.php']));
        rmdir($this->root . '/hotfixes');
        rmdir($this->root);
    }

    public function testEachOutcomeIsNamedAndNothingChanges(): void
    {
        $catalogue = new RuleCatalogue(new AssessRuleMapper(), dirname(__DIR__, 4) . '/rules');
        $findings = array_map(
            fn (string $name) => (new AssessFinding())->setRuleId('dependencies.hotfix.drop')
                ->setSubject('hotfixes/' . $name . '.patch'),
            ['in', 'out', 'other']
        );

        $found = (new PatchTargetCheck(new FindingFactory($catalogue)))->execute($this->root, $this->root, $findings);

        self::assertSame(
            ['security.patch.included', 'security.patch.needed', 'dependencies.patch.check'],
            array_map(fn ($finding) => $finding->getRuleId(), $found)
        );
        self::assertSame("one\nfixed\nthree\n", file_get_contents($this->root . '/code.php'));
    }

    private function patch(string $name, string $from, string $to): void
    {
        file_put_contents($this->root . '/hotfixes/' . $name . '.patch', "--- a/code.php\n+++ b/code.php\n"
            . "@@ -1,3 +1,3 @@\n one\n-$from\n+$to\n three\n");
    }
}
