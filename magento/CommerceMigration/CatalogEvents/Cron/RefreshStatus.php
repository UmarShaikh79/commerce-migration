<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Cron;

use CommerceMigration\CatalogEvents\Model\ResourceModel\Events;
use CommerceMigration\CatalogEvents\Service\CacheCleaner;

/**
 * Stores the status of each event and renews the pages when a sale opens or closes.
 */
class RefreshStatus
{
    /** @var Events */
    private Events $events;

    /** @var CacheCleaner */
    private CacheCleaner $cache;

    /**
     * Constructor.
     *
     * @param Events $events
     * @param CacheCleaner $cache
     */
    public function __construct(Events $events, CacheCleaner $cache)
    {
        $this->events = $events;
        $this->cache = $cache;
    }

    /**
     * Runs every minute.
     *
     * @return void
     */
    public function execute(): void
    {
        if ($this->events->refreshStatuses()) {
            $this->cache->clean();
        }
    }
}
