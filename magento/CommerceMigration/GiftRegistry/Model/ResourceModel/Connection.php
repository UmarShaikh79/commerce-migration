<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The database and table names, shared by the registry queries.
 */
abstract class Connection
{
    /** @var ResourceConnection */
    protected ResourceConnection $resource;

    /**
     * The database.
     *
     * @return AdapterInterface
     */
    protected function db(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * A table of the registry, or any other, with the shop's prefix.
     *
     * @param string $name
     * @return string
     */
    protected function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
