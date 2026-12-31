<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use CommerceMigration\Company\Api\Data\TeamInterface;
use Magento\Framework\DataObject;

/**
 * A team of a company.
 */
class Team extends DataObject implements TeamInterface
{
    /**
     * @inheritdoc
     */
    public function getId()
    {
        return $this->getData('id');
    }

    /**
     * @inheritdoc
     */
    public function setId($value)
    {
        return $this->setData('id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return $this->getData('name');
    }

    /**
     * @inheritdoc
     */
    public function setName($value)
    {
        return $this->setData('name', $value);
    }

    /**
     * @inheritdoc
     */
    public function getDescription()
    {
        return $this->getData('description');
    }

    /**
     * @inheritdoc
     */
    public function setDescription($value)
    {
        return $this->setData('description', $value);
    }
}
