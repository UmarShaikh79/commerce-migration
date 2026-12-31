<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Model\ResourceModel;

use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Data\SearchCriteria;
use CommerceMigration\GiftRegistry\Mapper\RegistryMapper;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * The stored registries with their event and people.
 */
class Registries extends Connection
{
    private const MAIN = 'magento_giftregistry_entity';

    private const EVENT = 'magento_giftregistry_data';

    private const PEOPLE = 'magento_giftregistry_person';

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
     * A registry by id, with its people.
     *
     * @param int $registryId
     * @return Registry|null
     */
    public function find(int $registryId): ?Registry
    {
        return $this->one($this->select()->where('e.entity_id = ?', $registryId));
    }

    /**
     * A registry by the key of its shared link.
     *
     * @param string $key
     * @return Registry|null
     */
    public function findByKey(string $key): ?Registry
    {
        return $key === '' ? null : $this->one($this->select()->where('e.url_key = ?', $key));
    }

    /**
     * A customer's registries, the newest first.
     *
     * @param int $customerId
     * @param int $websiteId
     * @return Registry[]
     */
    public function ofCustomer(int $customerId, int $websiteId): array
    {
        $select = $this->select()
            ->where('e.customer_id = ?', $customerId)
            ->where('e.website_id = ?', $websiteId)
            ->order('e.entity_id DESC');

        return array_map([$this->mapper, 'registry'], $this->db()->fetchAll($select));
    }

    /**
     * Every registry, for the admin.
     *
     * @return Registry[]
     */
    public function all(): array
    {
        $select = $this->select()->order('e.entity_id DESC')->limit(500);

        return array_map([$this->mapper, 'registry'], $this->db()->fetchAll($select));
    }

    /**
     * Public, active registries of a website that match. Names match from their start.
     *
     * @param SearchCriteria $criteria
     * @param int $websiteId
     * @return Registry[]
     */
    public function search(SearchCriteria $criteria, int $websiteId): array
    {
        $select = $this->select()
            ->join(['p' => $this->table(self::PEOPLE)], 'p.entity_id = e.entity_id', [])
            ->where('e.is_public = ?', 1)
            ->where('e.is_active = ?', 1)
            ->where('e.website_id = ?', $websiteId)
            ->group('e.entity_id')
            ->order('e.entity_id DESC')
            ->limit(100);
        if ($criteria->firstname !== '') {
            $select->where('p.firstname LIKE ?', $criteria->firstname . '%');
        }

        if ($criteria->lastname !== '') {
            $select->where('p.lastname LIKE ?', $criteria->lastname . '%');
        }

        if ($criteria->email !== '') {
            $select->where('p.email = ?', $criteria->email);
        }

        if ($criteria->key !== '') {
            $select->where('e.url_key = ?', $criteria->key);
        }

        if ($criteria->typeId !== 0) {
            $select->where('e.type_id = ?', $criteria->typeId);
        }

        return array_map([$this, 'withPeople'], array_map([$this->mapper, 'registry'], $this->db()->fetchAll($select)));
    }

    /**
     * Stores a registry with its event and people, and gives its id.
     *
     * @param Registry $registry
     * @return int
     */
    public function save(Registry $registry): int
    {
        $db = $this->db();
        $db->beginTransaction();
        try {
            $id = $this->saveMain($registry);

            $db->delete($this->table(self::EVENT), ['entity_id = ?' => $id]);
            if ($registry->event !== []) {
                $db->insert($this->table(self::EVENT), ['entity_id' => $id] + $registry->event);
            }

            $db->delete($this->table(self::PEOPLE), ['entity_id = ?' => $id]);
            foreach ($registry->registrants as $person) {
                $db->insert($this->table(self::PEOPLE), $this->mapper->registrantRow($person, $id));
            }

            $db->commit();
        } catch (\Exception $exception) {
            $db->rollBack();

            throw $exception;
        }

        return $id;
    }

    /**
     * Removes a registry and everything of it.
     *
     * @param int $registryId
     * @return void
     */
    public function delete(int $registryId): void
    {
        $this->db()->delete($this->table(self::MAIN), ['entity_id = ?' => $registryId]);
    }

    /**
     * Registries joined with their event.
     *
     * @return Select
     */
    private function select(): Select
    {
        return $this->db()->select()
            ->from(['e' => $this->table(self::MAIN)])
            ->joinLeft(
                ['d' => $this->table(self::EVENT)],
                'd.entity_id = e.entity_id',
                RegistryMapper::EVENT_FIELDS
            );
    }

    /**
     * The first match with its people.
     *
     * @param Select $select
     * @return Registry|null
     */
    private function one(Select $select): ?Registry
    {
        $row = $this->db()->fetchRow($select);

        return $row ? $this->withPeople($this->mapper->registry($row)) : null;
    }

    /**
     * Adds the people.
     *
     * @param Registry $registry
     * @return Registry
     */
    private function withPeople(Registry $registry): Registry
    {
        $select = $this->db()->select()
            ->from($this->table(self::PEOPLE))
            ->where('entity_id = ?', $registry->id)
            ->order('person_id');
        $registry->registrants = array_map([$this->mapper, 'registrant'], $this->db()->fetchAll($select));

        return $registry;
    }

    /**
     * Writes the registry row and gives its id.
     *
     * @param Registry $registry
     * @return int
     */
    private function saveMain(Registry $registry): int
    {
        $db = $this->db();
        if ($registry->id === 0) {
            $db->insert($this->table(self::MAIN), $this->mapper->row($registry));

            return (int) $db->lastInsertId($this->table(self::MAIN));
        }

        $db->update($this->table(self::MAIN), $this->mapper->row($registry), ['entity_id = ?' => $registry->id]);

        return $registry->id;
    }
}
