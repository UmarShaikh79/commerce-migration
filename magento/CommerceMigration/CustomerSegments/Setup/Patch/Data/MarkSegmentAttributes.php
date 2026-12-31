<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * On a store that has no choice yet, marks the usual attributes for use in segments.
 */
class MarkSegmentAttributes implements DataPatchInterface
{
    private const CODES = [
        'customer' => ['created_at', 'default_billing', 'default_shipping', 'dob', 'email', 'firstname', 'gender',
            'group_id', 'lastname'],
        'customer_address' => ['city', 'company', 'country_id', 'firstname', 'lastname', 'postcode', 'region_id',
            'street', 'telephone'],
    ];

    /** @var ModuleDataSetupInterface */
    private ModuleDataSetupInterface $setup;

    /**
     * Constructor.
     *
     * @param ModuleDataSetupInterface $setup
     */
    public function __construct(ModuleDataSetupInterface $setup)
    {
        $this->setup = $setup;
    }

    /**
     * Mark them, unless a choice was carried over.
     *
     * @return $this
     */
    public function apply()
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable('customer_eav_attribute');
        $chosen = $connection->select()->from($table, 'COUNT(*)')->where('is_used_for_customer_segment = ?', 1);
        if ((int) $connection->fetchOne($chosen) > 0) {
            return $this;
        }

        foreach (self::CODES as $entity => $codes) {
            $ids = $connection->select()
                ->from(['a' => $this->setup->getTable('eav_attribute')], 'attribute_id')
                ->join(['t' => $this->setup->getTable('eav_entity_type')], 't.entity_type_id = a.entity_type_id', [])
                ->where('t.entity_type_code = ?', $entity)
                ->where('a.attribute_code IN (?)', $codes);
            $connection->update(
                $table,
                ['is_used_for_customer_segment' => 1],
                ['attribute_id IN (?)' => $connection->fetchCol($ids)]
            );
        }

        return $this;
    }

    /**
     * No dependencies.
     *
     * @return array
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * No aliases.
     *
     * @return array
     */
    public function getAliases()
    {
        return [];
    }
}
