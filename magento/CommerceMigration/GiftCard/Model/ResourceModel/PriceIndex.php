<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Writes the lowest amount of each gift card into the price index being built.
 */
class PriceIndex
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * Apply the price index.
     *
     * @param string $indexTable
     * @param int $openFlagId attribute id of allow_open_amount
     * @param int $openMinimumId attribute id of open_amount_min
     * @return void
     */
    public function apply(string $indexTable, int $openFlagId, int $openMinimumId): void
    {
        $connection = $this->resource->getConnection();
        $linkField = $connection->tableColumnExists($this->table('catalog_product_entity'), 'row_id')
            ? 'row_id'
            : 'entity_id';
        $fixed = 'SELECT MIN(a.value) FROM ' . $this->table('magento_giftcard_amount') . ' a'
            . ' WHERE a.entity_id = i.entity_id AND a.website_id IN (0, i.website_id)';
        $open = 'SELECT m.value FROM ' . $this->table('catalog_product_entity_decimal') . ' m'
            . ' JOIN ' . $this->table('catalog_product_entity_int') . ' f ON f.' . $linkField . ' = m.' . $linkField
            . ' AND f.store_id = 0 AND f.attribute_id = ' . $openFlagId . ' AND f.value = 1'
            . ' WHERE m.' . $linkField . ' = i.entity_id AND m.store_id = 0 AND m.attribute_id = ' . $openMinimumId;
        $lowest = 'COALESCE(LEAST((' . $fixed . '), (' . $open . ')), (' . $fixed . '), (' . $open . '), 0)';
        $connection->query(
            'UPDATE ' . $indexTable . ' i JOIN ' . $this->table('catalog_product_entity')
            . " e ON e.entity_id = i.entity_id AND e.type_id = 'giftcard'"
            . ' SET i.price = ' . $lowest . ', i.final_price = ' . $lowest
            . ', i.min_price = ' . $lowest . ', i.max_price = ' . $lowest . ', i.tier_price = NULL'
        );
    }

    /**
     * Table the price index.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
