<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Where a record belongs.
 */
class Record
{
    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(
        ResourceConnection $resource
    ) {
        $this->resource = $resource;
    }

    private const SALES = [
        'order_id' => 'sales_order',
        'invoice_id' => 'sales_invoice',
        'shipment_id' => 'sales_shipment',
        'creditmemo_id' => 'sales_creditmemo',
    ];

    /**
     * The store of a sales record or the website of a customer. Null when there is no such record.
     *
     * @param string $param
     * @param int $id
     * @return int|null
     */
    public function place(string $param, int $id): ?int
    {
        $connection = $this->resource->getConnection();
        $table = self::SALES[$param] ?? 'customer_entity';
        $column = isset(self::SALES[$param]) ? 'store_id' : 'website_id';
        $select = $connection->select()
            ->from($this->resource->getTableName($table), [$column])
            ->where('entity_id = ?', $id);
        $value = $connection->fetchOne($select);

        return $value === false || $value === null ? null : (int) $value;
    }

    /**
     * Product websites.
     *
     * @param int $productId
     * @return int[]
     */
    public function productWebsites(int $productId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('catalog_product_website'), ['website_id'])
            ->where('product_id = ?', $productId);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * The ids from the tree root down to the category; empty when there is no such category.
     *
     * @param int $categoryId
     * @return int[]
     */
    public function categoryPath(int $categoryId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('catalog_category_entity'), ['path'])
            ->where('entity_id = ?', $categoryId);
        $path = (string) $connection->fetchOne($select);

        return $path === '' ? [] : array_map('intval', explode('/', $path));
    }
}
