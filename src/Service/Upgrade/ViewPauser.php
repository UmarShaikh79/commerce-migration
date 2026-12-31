<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\ResourceModel\Upgrade\TriggerResource;

/**
 * Before it creates new tables, setup:upgrade renews the triggers of every indexer that updates on schedule. One
 * that watches a table which does not exist yet stops the upgrade, so it is paused until the table is there.
 */
class ViewPauser
{
    /**
     * The views are switched on again also when the work fails, so a second run starts from the same database.
     *
     * @param TriggerResource $resource Database about to be upgraded.
     * @param array<string, string[]> $subscriptions The tables each view watches, by view.
     * @param callable $work A setup:upgrade run, real or dry.
     * @return mixed What the work returned.
     */
    public function during(TriggerResource $resource, array $subscriptions, callable $work): mixed
    {
        $paused = $this->pause($resource, $subscriptions);
        try {
            return $work();
        } finally {
            $this->resume($resource, $paused);
        }
    }

    /**
     * @param TriggerResource $resource Database about to be upgraded.
     * @param array<string, string[]> $subscriptions The tables each view watches, by view.
     * @return string[] The views that were paused.
     */
    private function pause(TriggerResource $resource, array $subscriptions): array
    {
        $paused = [];
        foreach ($resource->enabledViews() as $view) {
            if (!$this->misses($resource, $subscriptions[$view] ?? [])) {
                continue;
            }

            $resource->setViewMode($view, 'disabled');
            $paused[] = $view;
        }

        return $paused;
    }

    /**
     * @param TriggerResource $resource Upgraded database.
     * @param string[] $views The views that were paused.
     */
    private function resume(TriggerResource $resource, array $views): void
    {
        foreach ($views as $view) {
            $resource->setViewMode($view, 'enabled');
        }
    }

    /**
     * @param string[] $tables
     */
    private function misses(TriggerResource $resource, array $tables): bool
    {
        foreach ($tables as $table) {
            if (!$resource->hasTable($table)) {
                return true;
            }
        }

        return false;
    }
}
