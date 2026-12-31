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
 * The fixed amounts of a gift card product, per website. Website 0 counts everywhere.
 */
class Amounts
{
    private const TABLE = 'magento_giftcard_amount';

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
     * Rows the amounts.
     *
     * @param int $productId
     * @return array<int, array<string, mixed>>
     */
    public function rows(int $productId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table(), ['website_id', 'value'])
            ->where('entity_id = ?', $productId)
            ->order('value');

        return $connection->fetchAll($select);
    }

    /**
     * Values the amounts.
     *
     * @param int $productId
     * @param int $websiteId
     * @return float[]
     */
    public function values(int $productId, int $websiteId): array
    {
        $values = [];
        foreach ($this->rows($productId) as $row) {
            if (!in_array((int) $row['website_id'], [0, $websiteId], true)) {
                continue;
            }

            $values[] = (float) $row['value'];
        }

        return array_values(array_unique($values));
    }

    /**
     * Replace the amounts.
     *
     * @param int $productId
     * @param int $attributeId
     * @param array<int,array<string,mixed>> $rows
     * @return void
     */
    public function replace(int $productId, int $attributeId, array $rows): void
    {
        $connection = $this->resource->getConnection();
        $connection->delete($this->table(), ['entity_id = ?' => $productId]);
        foreach ($rows as $row) {
            $connection->insert($this->table(), [
                'entity_id' => $productId,
                'attribute_id' => $attributeId,
                'website_id' => (int) ($row['website_id'] ?? 0),
                'value' => (float) $row['value'],
            ]);
        }
    }

    /**
     * Writes the amounts of one website and leaves those of the others.
     *
     * @param int $productId
     * @param int $attributeId
     * @param int $websiteId
     * @param float[] $values
     * @return void
     */
    public function replaceForWebsite(int $productId, int $attributeId, int $websiteId, array $values): void
    {
        $connection = $this->resource->getConnection();
        $connection->delete($this->table(), ['entity_id = ?' => $productId, 'website_id = ?' => $websiteId]);
        foreach ($values as $value) {
            $connection->insert($this->table(), [
                'entity_id' => $productId,
                'attribute_id' => $attributeId,
                'website_id' => $websiteId,
                'value' => (float) $value,
            ]);
        }
    }

    /**
     * Table the amounts.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
