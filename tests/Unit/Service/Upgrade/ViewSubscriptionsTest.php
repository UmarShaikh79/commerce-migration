<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\Service\Upgrade\ViewSubscriptions;
use PHPUnit\Framework\TestCase;

class ViewSubscriptionsTest extends TestCase
{
    private string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/mview-test-' . bin2hex(random_bytes(4));
        $this->write('vendor/acme/search/src/module-words/etc', '<view id="words"/><view id="prices"/>');
        $this->write(
            'app/code/Acme/Price/etc',
            '<view id="prices"><subscriptions><table name="t" entity_column="id"/></subscriptions></view>'
        );
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->project));
    }

    public function testOnlyAViewNobodyGivesATableIsTableless(): void
    {
        self::assertSame(['words'], (new ViewSubscriptions())->tableless($this->project));
    }

    private function write(string $folder, string $views): void
    {
        mkdir($this->project . '/' . $folder, 0700, true);
        file_put_contents($this->project . '/' . $folder . '/mview.xml', "<config>$views</config>");
    }
}
