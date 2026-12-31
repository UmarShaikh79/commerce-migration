<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Model\ResourceModel;

use CommerceMigration\CatalogEvents\Data\Event;
use CommerceMigration\CatalogEvents\Mapper\EventMapper;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * The stored sale events and their images.
 */
class Events
{
    private const EVENTS = 'magento_catalogevent_event';

    private const IMAGES = 'magento_catalogevent_event_image';

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var EventMapper */
    private EventMapper $mapper;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param EventMapper $mapper
     */
    public function __construct(ResourceConnection $resource, EventMapper $mapper)
    {
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Every event, with the image of a store view.
     *
     * @param int $storeId
     * @return Event[]
     */
    public function all(int $storeId = 0): array
    {
        $select = $this->select($storeId)->order(['e.sort_order ASC', 'e.date_start ASC', 'e.event_id ASC']);

        return array_map([$this->mapper, 'map'], $this->db()->fetchAll($select));
    }

    /**
     * One event.
     *
     * @param int $eventId
     * @param int $storeId
     * @return Event|null
     */
    public function find(int $eventId, int $storeId = 0): ?Event
    {
        $row = $this->db()->fetchRow($this->select($storeId)->where('e.event_id = ?', $eventId));

        return $row ? $this->mapper->map($row) : null;
    }

    /**
     * The event of a category itself.
     *
     * @param int $categoryId
     * @return Event|null
     */
    public function ofCategory(int $categoryId): ?Event
    {
        $row = $this->db()->fetchRow($this->select(0)->where('e.category_id = ?', $categoryId));

        return $row ? $this->mapper->map($row) : null;
    }

    /**
     * The path of each category, as stored.
     *
     * @param int[] $categoryIds
     * @return array<int, string>
     */
    public function paths(array $categoryIds): array
    {
        $select = $this->db()->select()
            ->from($this->table('catalog_category_entity'), ['entity_id', 'path'])
            ->where('entity_id IN (?)', $categoryIds);

        return $this->db()->fetchPairs($select);
    }

    /**
     * Stores an event and gives its id.
     *
     * @param Event $event
     * @return int
     */
    public function save(Event $event): int
    {
        $row = [
            'category_id' => $event->categoryId,
            'date_start' => $event->start,
            'date_end' => $event->end,
            'display_state' => $event->display,
            'sort_order' => $event->sortOrder,
            'status' => $event->status,
        ];
        if ($event->id !== 0) {
            $this->db()->update($this->table(self::EVENTS), $row, ['event_id = ?' => $event->id]);

            return $event->id;
        }

        $this->db()->insert($this->table(self::EVENTS), $row);

        return (int) $this->db()->lastInsertId($this->table(self::EVENTS));
    }

    /**
     * Removes an event and its images.
     *
     * @param int $eventId
     * @return void
     */
    public function delete(int $eventId): void
    {
        $this->db()->delete($this->table(self::EVENTS), ['event_id = ?' => $eventId]);
    }

    /**
     * Sets or removes the image of one store view.
     *
     * @param int $eventId
     * @param int $storeId
     * @param string $image Empty removes it.
     * @return void
     */
    public function setImage(int $eventId, int $storeId, string $image): void
    {
        if ($image === '') {
            $where = ['event_id = ?' => $eventId, 'store_id = ?' => $storeId];
            $this->db()->delete($this->table(self::IMAGES), $where);

            return;
        }

        $row = ['event_id' => $eventId, 'store_id' => $storeId, 'image' => $image];
        $this->db()->insertOnDuplicate($this->table(self::IMAGES), $row, ['image']);
    }

    /**
     * Writes the status each event has now, and says whether any changed.
     *
     * @return bool
     */
    public function refreshStatuses(): bool
    {
        $changed = false;
        foreach ($this->all() as $event) {
            $where = ['event_id = ?' => $event->id, 'status <> ?' => $event->status];
            $changed = $this->db()->update($this->table(self::EVENTS), ['status' => $event->status], $where) > 0
                || $changed;
        }

        return $changed;
    }

    /**
     * Events joined with the image of the store view, or the default one.
     *
     * @param int $storeId
     * @return Select
     */
    private function select(int $storeId): Select
    {
        return $this->db()->select()
            ->from(['e' => $this->table(self::EVENTS)])
            ->joinLeft(['d' => $this->table(self::IMAGES)], 'd.event_id = e.event_id AND d.store_id = 0', [])
            ->joinLeft(
                ['s' => $this->table(self::IMAGES)],
                's.event_id = e.event_id AND s.store_id = ' . $storeId,
                ['image' => new \Zend_Db_Expr('COALESCE(s.image, d.image)')]
            );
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
}
