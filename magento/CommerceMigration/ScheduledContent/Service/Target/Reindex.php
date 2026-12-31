<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service\Target;

use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Indexer\CacheContext;
use Magento\Framework\Indexer\IndexerRegistry;

/**
 * Brings indexes and cached pages in step with a value written to the database.
 */
class Reindex
{
    /** @var IndexerRegistry */
    private IndexerRegistry $indexers;

    /** @var CacheContext */
    private CacheContext $cacheContext;

    /** @var ManagerInterface */
    private ManagerInterface $events;

    /**
     * Constructor.
     *
     * @param IndexerRegistry $indexers
     * @param CacheContext $cacheContext
     * @param ManagerInterface $events
     */
    public function __construct(IndexerRegistry $indexers, CacheContext $cacheContext, ManagerInterface $events)
    {
        $this->indexers = $indexers;
        $this->cacheContext = $cacheContext;
        $this->events = $events;
    }

    /**
     * Reindexes one row where indexes update on save, and drops what is cached for it.
     *
     * @param string[] $indexerIds
     * @param string $cacheTag
     * @param int $entityId
     * @return void
     */
    public function row(array $indexerIds, string $cacheTag, int $entityId): void
    {
        foreach ($indexerIds as $indexerId) {
            $indexer = $this->indexers->get($indexerId);
            if (!$indexer->isScheduled()) {
                $indexer->reindexRow($entityId);
            }
        }

        $this->cacheContext->registerEntities($cacheTag, [$entityId]);
        $this->events->dispatch('clean_cache_by_tags', ['object' => $this->cacheContext]);
    }
}
