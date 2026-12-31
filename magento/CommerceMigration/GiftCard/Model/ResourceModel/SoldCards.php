<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * The codes made for one order line, kept in the line's own product options.
 */
class SoldCards
{
    private const TABLE = 'sales_order_item';

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param Json $json
     */
    public function __construct(ResourceConnection $resource, Json $json)
    {
        $this->resource = $resource;
        $this->json = $json;
    }

    /**
     * Read and lock the options of a line, so two requests cannot both make its cards.
     *
     * @param int $itemId
     * @return array<string, mixed>
     */
    public function lock(int $itemId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table(), 'product_options')
            ->where('item_id = ?', $itemId)
            ->forUpdate(true);
        $stored = (string) $connection->fetchOne($select);

        return $stored === '' ? [] : (array) $this->json->unserialize($stored);
    }

    /**
     * Save the sold cards.
     *
     * @param int $itemId
     * @param array<string,mixed> $options
     * @return void
     */
    public function save(int $itemId, array $options): void
    {
        $this->resource->getConnection()->update(
            $this->table(),
            ['product_options' => $this->json->serialize($options)],
            ['item_id = ?' => $itemId]
        );
    }

    /**
     * Table the sold cards.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
