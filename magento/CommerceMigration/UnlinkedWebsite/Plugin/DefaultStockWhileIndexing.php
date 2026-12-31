<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\UnlinkedWebsite\Plugin;

use CommerceMigration\UnlinkedWebsite\Model\IndexingState;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\InventoryApi\Api\Data\StockInterface;
use Magento\InventoryApi\Api\StockRepositoryInterface;
use Magento\InventoryCatalogApi\Api\DefaultStockProviderInterface;
use Magento\InventorySalesApi\Api\StockResolverInterface;

/**
 * A website with no stock was tolerated by the old store. During option price indexing only, it counts as the
 * default stock. Nothing is saved, so the website stays unlinked.
 */
class DefaultStockWhileIndexing
{
    /** @var \CommerceMigration\UnlinkedWebsite\Model\IndexingState */
    private IndexingState $state;

    /** @var \Magento\InventoryApi\Api\StockRepositoryInterface */
    private StockRepositoryInterface $stockRepository;

    /** @var \Magento\InventoryCatalogApi\Api\DefaultStockProviderInterface */
    private DefaultStockProviderInterface $defaultStockProvider;

    /**
     * Constructor.
     *
     * @param IndexingState $state
     * @param StockRepositoryInterface $stockRepository
     * @param DefaultStockProviderInterface $defaultStockProvider
     */
    public function __construct(
        IndexingState $state,
        StockRepositoryInterface $stockRepository,
        DefaultStockProviderInterface $defaultStockProvider
    ) {
        $this->state = $state;
        $this->stockRepository = $stockRepository;
        $this->defaultStockProvider = $defaultStockProvider;
    }

    /**
     * Runs around execute().
     *
     * @param StockResolverInterface $subject
     * @param callable $proceed
     * @param string $type
     * @param string $code
     * @return StockInterface
     * @throws NoSuchEntityException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundExecute(
        StockResolverInterface $subject,
        callable $proceed,
        string $type,
        string $code
    ): StockInterface {
        try {
            return $proceed($type, $code);
        } catch (NoSuchEntityException $exception) {
            if (!$this->state->isActive()) {
                throw $exception;
            }

            return $this->stockRepository->get($this->defaultStockProvider->getId());
        }
    }
}
