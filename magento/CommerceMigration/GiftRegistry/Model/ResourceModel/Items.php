<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Model\ResourceModel;

use CommerceMigration\GiftRegistry\Data\Item;
use CommerceMigration\GiftRegistry\Mapper\RegistryMapper;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * The wished products.
 */
class Items extends Connection
{
    private const ITEMS = 'magento_giftregistry_item';

    private const OPTIONS = 'magento_giftregistry_item_option';

    /** @var RegistryMapper */
    private RegistryMapper $mapper;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param RegistryMapper $mapper
     */
    public function __construct(ResourceConnection $resource, RegistryMapper $mapper)
    {
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * The products of a registry.
     *
     * @param int $registryId
     * @return Item[]
     */
    public function ofRegistry(int $registryId): array
    {
        $select = $this->select()->where('i.entity_id = ?', $registryId)->order('i.item_id');

        return array_map([$this->mapper, 'item'], $this->db()->fetchAll($select));
    }

    /**
     * One wished product.
     *
     * @param int $itemId
     * @return Item|null
     */
    public function find(int $itemId): ?Item
    {
        $row = $this->db()->fetchRow($this->select()->where('i.item_id = ?', $itemId));

        return $row ? $this->mapper->item($row) : null;
    }

    /**
     * Adds a product with its options.
     *
     * @param Item $item
     * @return void
     */
    public function add(Item $item): void
    {
        $this->db()->insert($this->table(self::ITEMS), [
            'entity_id' => $item->registryId,
            'product_id' => $item->productId,
            'qty' => $item->qty,
        ]);
        $this->db()->insert($this->table(self::OPTIONS), [
            'item_id' => (int) $this->db()->lastInsertId($this->table(self::ITEMS)),
            'product_id' => $item->productId,
            'code' => 'info_buyRequest',
            'value' => $this->mapper->encode($item->buyRequest),
        ]);
    }

    /**
     * Stores the wished quantity and the note.
     *
     * @param Item $item
     * @return void
     */
    public function update(Item $item): void
    {
        $this->db()->update(
            $this->table(self::ITEMS),
            ['qty' => $item->qty, 'note' => $item->note],
            ['item_id = ?' => $item->id]
        );
    }

    /**
     * Counts bought units.
     *
     * @param int $itemId
     * @param float $qty
     * @return void
     */
    public function addFulfilled(int $itemId, float $qty): void
    {
        $this->db()->update(
            $this->table(self::ITEMS),
            ['qty_fulfilled' => new \Zend_Db_Expr('COALESCE(qty_fulfilled, 0) + ' . $qty)],
            ['item_id = ?' => $itemId]
        );
    }

    /**
     * Removes a wished product.
     *
     * @param int $itemId
     * @return void
     */
    public function delete(int $itemId): void
    {
        $this->db()->delete($this->table(self::ITEMS), ['item_id = ?' => $itemId]);
    }

    /**
     * Removes a product from every registry.
     *
     * @param int $productId
     * @return void
     */
    public function deleteProduct(int $productId): void
    {
        $this->db()->delete($this->table(self::ITEMS), ['product_id = ?' => $productId]);
    }

    /**
     * Products joined with the chosen options.
     *
     * @return Select
     */
    private function select(): Select
    {
        return $this->db()->select()
            ->from(['i' => $this->table(self::ITEMS)])
            ->joinLeft(
                ['o' => $this->table(self::OPTIONS)],
                "o.item_id = i.item_id AND o.code = 'info_buyRequest'",
                ['buy_request' => 'value']
            );
    }
}
