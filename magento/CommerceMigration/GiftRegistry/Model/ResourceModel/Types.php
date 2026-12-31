<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Model\ResourceModel;

use CommerceMigration\GiftRegistry\Data\Type;
use CommerceMigration\GiftRegistry\Mapper\TypeMapper;
use Magento\Framework\App\ResourceConnection;

/**
 * The registry types.
 */
class Types extends Connection
{
    /** @var TypeMapper */
    private TypeMapper $mapper;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param TypeMapper $mapper
     */
    public function __construct(ResourceConnection $resource, TypeMapper $mapper)
    {
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Every type, with the labels of a store view.
     *
     * @param int $storeId
     * @return array<int, Type> By id.
     */
    public function all(int $storeId = 0): array
    {
        $select = $this->db()->select()
            ->from(['t' => $this->table('magento_giftregistry_type')])
            ->joinLeft(
                ['d' => $this->table('magento_giftregistry_type_info')],
                'd.type_id = t.type_id AND d.store_id = 0',
                []
            )
            ->joinLeft(
                ['s' => $this->table('magento_giftregistry_type_info')],
                's.type_id = t.type_id AND s.store_id = ' . $storeId,
                [
                    'label' => new \Zend_Db_Expr('COALESCE(s.label, d.label)'),
                    'is_listed' => new \Zend_Db_Expr('COALESCE(s.is_listed, d.is_listed, 1)'),
                    'sort_order' => new \Zend_Db_Expr('COALESCE(s.sort_order, d.sort_order, 0)'),
                ]
            )
            ->order(['sort_order', 't.type_id']);
        $types = [];
        foreach ($this->db()->fetchAll($select) as $row) {
            $type = $this->mapper->map($row);
            $types[$type->id] = $type;
        }

        return $types;
    }

    /**
     * Changes how a type is named and listed by default.
     *
     * @param int $typeId
     * @param string $label
     * @param bool $listed
     * @param int $sortOrder
     * @return void
     */
    public function saveInfo(int $typeId, string $label, bool $listed, int $sortOrder): void
    {
        $this->db()->insertOnDuplicate(
            $this->table('magento_giftregistry_type_info'),
            ['type_id' => $typeId, 'store_id' => 0, 'label' => $label, 'is_listed' => (int) $listed,
                'sort_order' => $sortOrder],
            ['label', 'is_listed', 'sort_order']
        );
    }
}
