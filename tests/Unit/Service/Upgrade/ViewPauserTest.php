<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\ResourceModel\Upgrade\TriggerResource;
use CommerceMigration\Service\Upgrade\ViewPauser;
use CommerceMigration\Service\Upgrade\ViewSubscriptions;
use PHPUnit\Framework\TestCase;

/**
 * A view that watches a table still to be created is paused for the upgrade, and switched on again after it.
 */
class ViewPauserTest extends TestCase
{
    public function testOnlyAViewMissingATableIsPausedAndThenResumed(): void
    {
        $modes = [];
        $resource = $this->createMock(TriggerResource::class);
        $resource->method('enabledViews')->willReturn(['search', 'prices']);
        $resource->method('hasTable')->willReturnCallback(static fn (string $table): bool => $table !== 'new_table');
        $resource->method('setViewMode')->willReturnCallback(function (string $view, string $mode) use (&$modes): void {
            $modes[] = $view . ' ' . $mode;
        });
        $watched = ['search' => ['product', 'new_table'], 'prices' => ['product']];

        try {
            (new ViewPauser())->during($resource, $watched, function () use (&$modes): void {
                $modes[] = 'upgrade';

                throw new \RuntimeException('stopped');
            });
        } catch (\RuntimeException $exception) {
            $modes[] = $exception->getMessage();
        }

        self::assertSame(['search disabled', 'upgrade', 'search enabled', 'stopped'], $modes);
    }

    public function testTheTablesOfAViewAreReadFromEveryModule(): void
    {
        $project = sys_get_temp_dir() . '/views-' . bin2hex(random_bytes(6));
        foreach (['A' => 'first', 'B' => 'second'] as $module => $table) {
            mkdir($project . '/app/code/Acme/' . $module . '/etc', 0700, true);
            file_put_contents(
                $project . '/app/code/Acme/' . $module . '/etc/mview.xml',
                '<config><view id="search"><subscriptions><table name="' . $table . '"/></subscriptions></view></config>'
            );
        }

        $tables = (new ViewSubscriptions())->tables($project);
        exec('rm -rf ' . escapeshellarg($project));

        self::assertSame(['search' => ['first', 'second']], $tables);
    }
}
