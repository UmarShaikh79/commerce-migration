<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Model\ResourceModel;

use CommerceMigration\CustomerAttributes\Model\AttributeTypes;
use Magento\Framework\App\ResourceConnection;

/**
 * Lists the attributes users added.
 */
class AttributeList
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

    /**
     * All user defined customer and address attributes.
     *
     * @return array
     */
    public function all(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['a' => $this->resource->getTableName('eav_attribute')], [
                'attribute_id', 'attribute_code', 'frontend_label', 'frontend_input', 'is_required',
            ])
            ->join(
                ['t' => $this->resource->getTableName('eav_entity_type')],
                't.entity_type_id = a.entity_type_id',
                ['entity' => 'entity_type_code']
            )
            ->join(
                ['c' => $this->resource->getTableName('customer_eav_attribute')],
                'c.attribute_id = a.attribute_id',
                ['is_visible', 'sort_order']
            )
            ->where('t.entity_type_code IN (?)', [AttributeTypes::CUSTOMER, AttributeTypes::ADDRESS])
            ->where('a.is_user_defined = ?', 1)
            ->order(['t.entity_type_code', 'c.sort_order', 'a.attribute_code']);

        return $connection->fetchAll($select);
    }
}
