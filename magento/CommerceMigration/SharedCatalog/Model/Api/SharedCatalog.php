<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\Api;

use CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterface;
use Magento\Framework\DataObject;

/**
 * A shared catalog's data.
 */
class SharedCatalog extends DataObject implements SharedCatalogInterface
{
    /**
     * @inheritdoc
     */
    public function getId()
    {
        $value = $this->getData('entity_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setId($id)
    {
        return $this->setData('entity_id', $id);
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        $value = $this->getData('name');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setName($name)
    {
        return $this->setData('name', $name);
    }

    /**
     * @inheritdoc
     */
    public function getDescription()
    {
        $value = $this->getData('description');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setDescription($description)
    {
        return $this->setData('description', $description);
    }

    /**
     * @inheritdoc
     */
    public function getCustomerGroupId()
    {
        $value = $this->getData('customer_group_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCustomerGroupId($customerGroupId)
    {
        return $this->setData('customer_group_id', $customerGroupId);
    }

    /**
     * @inheritdoc
     */
    public function getType()
    {
        $value = $this->getData('type');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setType($type)
    {
        return $this->setData('type', $type);
    }

    /**
     * @inheritdoc
     */
    public function getCreatedAt()
    {
        $value = $this->getData('created_at');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCreatedAt($createdAt)
    {
        return $this->setData('created_at', $createdAt);
    }

    /**
     * @inheritdoc
     */
    public function getCreatedBy()
    {
        $value = $this->getData('created_by');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCreatedBy($createdBy)
    {
        return $this->setData('created_by', $createdBy);
    }

    /**
     * @inheritdoc
     */
    public function getStoreId()
    {
        $value = $this->getData('store_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setStoreId($storeId)
    {
        return $this->setData('store_id', $storeId);
    }

    /**
     * @inheritdoc
     */
    public function getTaxClassId()
    {
        $value = $this->getData('tax_class_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setTaxClassId($taxClassId)
    {
        return $this->setData('tax_class_id', $taxClassId);
    }
}
