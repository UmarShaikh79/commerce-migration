<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Model\ResourceModel;

use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\App\ResourceConnection;

/**
 * The stored value of one attribute in one store view, without the fallback to all store views.
 */
class AttributeValues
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
     * The value, or null when none is stored.
     *
     * @param AbstractAttribute $attribute
     * @param int $entityId
     * @param int $storeId
     * @return string|null
     */
    public function read(AbstractAttribute $attribute, int $entityId, int $storeId): ?string
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($attribute->getBackendTable(), 'value')
            ->where('entity_id = ?', $entityId)
            ->where('attribute_id = ?', (int) $attribute->getAttributeId())
            ->where('store_id = ?', $storeId);
        $value = $connection->fetchOne($select);

        return $value === false || $value === null ? null : (string) $value;
    }

    /**
     * Stores the value.
     *
     * @param AbstractAttribute $attribute
     * @param int $entityId
     * @param int $storeId
     * @param string $value
     * @return void
     */
    public function write(AbstractAttribute $attribute, int $entityId, int $storeId, string $value): void
    {
        $this->resource->getConnection()->insertOnDuplicate($attribute->getBackendTable(), [
            'entity_id' => $entityId,
            'attribute_id' => (int) $attribute->getAttributeId(),
            'store_id' => $storeId,
            'value' => $value,
        ], ['value']);
    }

    /**
     * Removes the value, so the default applies again.
     *
     * @param AbstractAttribute $attribute
     * @param int $entityId
     * @param int $storeId
     * @return void
     */
    public function delete(AbstractAttribute $attribute, int $entityId, int $storeId): void
    {
        $this->resource->getConnection()->delete($attribute->getBackendTable(), [
            'entity_id = ?' => $entityId,
            'attribute_id = ?' => (int) $attribute->getAttributeId(),
            'store_id = ?' => $storeId,
        ]);
    }
}
