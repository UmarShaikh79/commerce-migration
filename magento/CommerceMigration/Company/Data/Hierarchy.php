<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use CommerceMigration\Company\Api\Data\HierarchyInterface;
use Magento\Framework\DataObject;

/**
 * One place in a company tree.
 */
class Hierarchy extends DataObject implements HierarchyInterface
{
    /**
     * @inheritdoc
     */
    public function getStructureId()
    {
        return $this->getData('structure_id');
    }

    /**
     * @inheritdoc
     */
    public function setStructureId($value)
    {
        return $this->setData('structure_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getEntityId()
    {
        return $this->getData('entity_id');
    }

    /**
     * @inheritdoc
     */
    public function setEntityId($value)
    {
        return $this->setData('entity_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getEntityType()
    {
        return $this->getData('entity_type');
    }

    /**
     * @inheritdoc
     */
    public function setEntityType($value)
    {
        return $this->setData('entity_type', $value);
    }

    /**
     * @inheritdoc
     */
    public function getStructureParentId()
    {
        return $this->getData('structure_parent_id');
    }

    /**
     * @inheritdoc
     */
    public function setStructureParentId($value)
    {
        return $this->setData('structure_parent_id', $value);
    }
}
