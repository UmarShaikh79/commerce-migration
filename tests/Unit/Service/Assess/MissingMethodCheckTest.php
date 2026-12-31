<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Assess;

use CommerceMigration\Data\Assess\UsageItem;
use CommerceMigration\Mapper\Assess\AssessRuleMapper;
use CommerceMigration\Service\Assess\Database\MissingMethodCheck;
use CommerceMigration\Service\Assess\FindingFactory;
use CommerceMigration\Service\Assess\RuleCatalogue;
use PHPUnit\Framework\TestCase;

/**
 * A switched-on method that no module of the new project declares is a blocker.
 */
final class MissingMethodCheckTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/methods-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/vendor/a/b/etc', 0700, true);
        file_put_contents($this->root . '/vendor/a/b/etc/config.xml', '<config><default><payment><checkmo/>'
            . '</payment><carriers><flatrate/></carriers></default></config>');
    }

    protected function tearDown(): void
    {
        unlink($this->root . '/vendor/a/b/etc/config.xml');
        foreach (['/vendor/a/b/etc', '/vendor/a/b', '/vendor/a', '/vendor', ''] as $folder) {
            rmdir($this->root . $folder);
        }
    }

    public function testOnlyTheMissingOnesAreNamed(): void
    {
        $catalogue = new RuleCatalogue(new AssessRuleMapper(), dirname(__DIR__, 4) . '/rules');
        $usage = [];
        foreach ([['Payment', 'checkmo'], ['Payment', 'acme_pay'], ['Carriers', 'flatrate'], ['Carriers', 'ups']] as $one) {
            $section = $one[0] === 'Payment' ? 'Payment methods switched on' : 'Carriers switched on';
            $usage[] = (new UsageItem())->setSection($section)->setName($one[1])->setValue('on');
        }

        $found = (new MissingMethodCheck(new FindingFactory($catalogue)))->execute($this->root, $usage);

        self::assertSame(
            ['payment.missing acme_pay', 'shipping.missing ups'],
            array_map(fn ($finding) => $finding->getRuleId() . ' ' . $finding->getSubject(), $found)
        );
    }
}
