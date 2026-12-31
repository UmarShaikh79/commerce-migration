<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Model\ResourceModel;

use CommerceMigration\GiftWrapping\Data\Wrapping;
use CommerceMigration\GiftWrapping\Mapper\WrappingMapper;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * The stored wrapping designs.
 */
class Wrappings
{
    private const MAIN = 'magento_giftwrapping';

    private const NAMES = 'magento_giftwrapping_store_attributes';

    private const WEBSITES = 'magento_giftwrapping_website';

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var WrappingMapper */
    private WrappingMapper $mapper;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param WrappingMapper $mapper
     */
    public function __construct(ResourceConnection $resource, WrappingMapper $mapper)
    {
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Every wrapping.
     *
     * @return Wrapping[]
     */
    public function all(): array
    {
        return array_map([$this->mapper, 'map'], $this->db()->fetchAll($this->select(0)));
    }

    /**
     * Enabled wrappings of a website.
     *
     * @param int $websiteId
     * @param int $storeId
     * @return Wrapping[]
     */
    public function available(int $websiteId, int $storeId): array
    {
        $select = $this->select($storeId)
            ->join(['ws' => $this->table(self::WEBSITES)], 'ws.wrapping_id = w.wrapping_id', [])
            ->where('ws.website_id = ?', $websiteId)
            ->where('w.status = ?', 1);

        return array_map([$this->mapper, 'map'], $this->db()->fetchAll($select));
    }

    /**
     * One wrapping, enabled or not.
     *
     * @param int $wrappingId
     * @param int $storeId
     * @return Wrapping|null
     */
    public function find(int $wrappingId, int $storeId = 0): ?Wrapping
    {
        $row = $this->db()->fetchRow($this->select($storeId)->where('w.wrapping_id = ?', $wrappingId));

        return $row ? $this->mapper->map($row) : null;
    }

    /**
     * The name of each store view, 0 being the default.
     *
     * @param int $wrappingId
     * @return array<int, string>
     */
    public function names(int $wrappingId): array
    {
        $select = $this->db()->select()
            ->from($this->table(self::NAMES), ['store_id', 'design'])
            ->where('wrapping_id = ?', $wrappingId);

        return $this->db()->fetchPairs($select);
    }

    /**
     * Websites a wrapping is offered on.
     *
     * @param int $wrappingId
     * @return int[]
     */
    public function websiteIds(int $wrappingId): array
    {
        $select = $this->db()->select()
            ->from($this->table(self::WEBSITES), ['website_id'])
            ->where('wrapping_id = ?', $wrappingId);

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Stores a wrapping with its names and websites, and gives its id.
     *
     * @param Wrapping $wrapping
     * @param array<int,string> $names
     * @param int[] $websiteIds
     * @return int
     */
    public function save(Wrapping $wrapping, array $names, array $websiteIds): int
    {
        $row = ['status' => (int) $wrapping->enabled, 'base_price' => $wrapping->price];
        if ($wrapping->image !== '') {
            $row['image'] = $wrapping->image;
        }

        $id = $this->saveMain($wrapping->id, $row);

        $this->db()->delete($this->table(self::NAMES), ['wrapping_id = ?' => $id]);
        foreach ($names as $storeId => $name) {
            $this->db()->insert(
                $this->table(self::NAMES),
                ['wrapping_id' => $id, 'store_id' => $storeId, 'design' => $name]
            );
        }

        $this->db()->delete($this->table(self::WEBSITES), ['wrapping_id = ?' => $id]);
        foreach ($websiteIds as $websiteId) {
            $this->db()->insert($this->table(self::WEBSITES), ['wrapping_id' => $id, 'website_id' => $websiteId]);
        }

        return $id;
    }

    /**
     * Removes a wrapping.
     *
     * @param int $wrappingId
     * @return void
     */
    public function delete(int $wrappingId): void
    {
        $this->db()->delete($this->table(self::MAIN), ['wrapping_id = ?' => $wrappingId]);
    }

    /**
     * Wrappings with the name of the store view, or the default one.
     *
     * @param int $storeId
     * @return Select
     */
    private function select(int $storeId): Select
    {
        return $this->db()->select()
            ->from(['w' => $this->table(self::MAIN)])
            ->joinLeft(['d' => $this->table(self::NAMES)], 'd.wrapping_id = w.wrapping_id AND d.store_id = 0', [])
            ->joinLeft(
                ['s' => $this->table(self::NAMES)],
                's.wrapping_id = w.wrapping_id AND s.store_id = ' . $storeId,
                ['name' => new \Zend_Db_Expr('COALESCE(s.design, d.design)')]
            )
            ->order('w.wrapping_id');
    }

    /**
     * The database.
     *
     * @return AdapterInterface
     */
    private function db(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * A table name with the shop's prefix.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }

    /**
     * Writes the wrapping row and gives its id.
     *
     * @param int $id 0 for a new wrapping.
     * @param array<string,mixed> $row
     * @return int
     */
    private function saveMain(int $id, array $row): int
    {
        if ($id === 0) {
            $this->db()->insert($this->table(self::MAIN), $row);

            return (int) $this->db()->lastInsertId($this->table(self::MAIN));
        }

        $this->db()->update($this->table(self::MAIN), $row, ['wrapping_id = ?' => $id]);

        return $id;
    }
}
