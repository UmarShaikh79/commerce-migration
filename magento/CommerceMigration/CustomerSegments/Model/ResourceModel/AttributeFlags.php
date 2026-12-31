<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Which customer and address attributes segments may use.
 */
class AttributeFlags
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
     * Attributes that can be offered, with their current choice.
     *
     * @return array
     */
    public function all(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['a' => $this->table('eav_attribute')], ['attribute_id', 'attribute_code', 'frontend_label'])
            ->join(
                ['t' => $this->table('eav_entity_type')],
                't.entity_type_id = a.entity_type_id',
                ['entity_type_code']
            )
            ->join(
                ['c' => $this->table('customer_eav_attribute')],
                'c.attribute_id = a.attribute_id',
                ['is_used_for_customer_segment']
            )
            ->where('t.entity_type_code IN (?)', ['customer', 'customer_address'])
            ->where('a.frontend_label IS NOT NULL')
            ->where('a.frontend_input NOT IN (?)', ['file', 'image'])
            ->order(['t.entity_type_code', 'a.frontend_label']);

        return $connection->fetchAll($select);
    }

    /**
     * Use exactly these, among the attributes that can be offered.
     *
     * @param int[] $chosen
     * @return void
     */
    public function save(array $chosen): void
    {
        $offered = array_map('intval', array_column($this->all(), 'attribute_id'));
        foreach (['1' => array_intersect($offered, $chosen), '0' => array_diff($offered, $chosen)] as $flag => $ids) {
            if ($ids) {
                $this->resource->getConnection()->update(
                    $this->table('customer_eav_attribute'),
                    ['is_used_for_customer_segment' => (int) $flag],
                    ['attribute_id IN (?)' => array_values($ids)]
                );
            }
        }
    }

    /**
     * Full table name.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
