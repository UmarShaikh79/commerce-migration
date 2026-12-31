<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\UnlinkedWebsite\Plugin;

use CommerceMigration\UnlinkedWebsite\Model\IndexingState;
use Magento\InventoryConfigurableProduct\Pricing\Price\Indexer\OptionsIndexer;

/**
 * Marks the one piece of price indexing that asks every website for a stock.
 */
class MarkOptionsIndexing
{
    /** @var \CommerceMigration\UnlinkedWebsite\Model\IndexingState */
    private IndexingState $state;

    /**
     * Constructor.
     *
     * @param IndexingState $state
     */
    public function __construct(IndexingState $state)
    {
        $this->state = $state;
    }

    /**
     * Runs around execute().
     *
     * @param OptionsIndexer $subject
     * @param callable $proceed
     * @param string $indexTable
     * @param string $tempIndexTable
     * @param array|null $entityIds
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundExecute(
        OptionsIndexer $subject,
        callable $proceed,
        string $indexTable,
        string $tempIndexTable,
        ?array $entityIds = null
    ): void {
        $this->state->setActive(true);
        try {
            $proceed($indexTable, $tempIndexTable, $entityIds);
        } finally {
            $this->state->setActive(false);
        }
    }
}
