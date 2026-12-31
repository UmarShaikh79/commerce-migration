<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DataObject;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Psr\Log\LoggerInterface;

/**
 * The grid table of quotes as a collection.
 */
class GridCollection extends AbstractDb
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param EntityFactoryInterface $entityFactory
     * @param LoggerInterface $logger
     * @param FetchStrategyInterface $fetchStrategy
     * @param ResourceConnection $resource
     */
    public function __construct(
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ResourceConnection $resource
    ) {
        $this->resource = $resource;
        parent::__construct($entityFactory, $logger, $fetchStrategy, $resource->getConnection());
        $this->setItemObjectClass(DataObject::class);
        $this->getSelect()->from($resource->getTableName('negotiable_quote_grid'));
    }

    /**
     * Get resource.
     *
     * @return ResourceConnection
     */
    public function getResource()
    {
        return $this->resource;
    }
}
