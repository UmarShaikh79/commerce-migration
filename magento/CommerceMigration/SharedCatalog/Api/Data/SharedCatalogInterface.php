<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Api\Data;

/**
 * A shared catalog as the APIs exchange it.
 */
interface SharedCatalogInterface
{
    /**
     * Get id.
     *
     * @return int|null
     */
    public function getId();

    /**
     * Set id.
     *
     * @param int|null $id
     * @return $this
     */
    public function setId($id);

    /**
     * Get name.
     *
     * @return string|null
     */
    public function getName();

    /**
     * Set name.
     *
     * @param string|null $name
     * @return $this
     */
    public function setName($name);

    /**
     * Get description.
     *
     * @return string|null
     */
    public function getDescription();

    /**
     * Set description.
     *
     * @param string|null $description
     * @return $this
     */
    public function setDescription($description);

    /**
     * Get customer group id.
     *
     * @return int|null
     */
    public function getCustomerGroupId();

    /**
     * Set customer group id.
     *
     * @param int|null $customerGroupId
     * @return $this
     */
    public function setCustomerGroupId($customerGroupId);

    /**
     * Get type.
     *
     * @return int|null
     */
    public function getType();

    /**
     * Set type.
     *
     * @param int|null $type
     * @return $this
     */
    public function setType($type);

    /**
     * Get created at.
     *
     * @return string|null
     */
    public function getCreatedAt();

    /**
     * Set created at.
     *
     * @param string|null $createdAt
     * @return $this
     */
    public function setCreatedAt($createdAt);

    /**
     * Get created by.
     *
     * @return int|null
     */
    public function getCreatedBy();

    /**
     * Set created by.
     *
     * @param int|null $createdBy
     * @return $this
     */
    public function setCreatedBy($createdBy);

    /**
     * Get store id.
     *
     * @return int|null
     */
    public function getStoreId();

    /**
     * Set store id.
     *
     * @param int|null $storeId
     * @return $this
     */
    public function setStoreId($storeId);

    /**
     * Get tax class id.
     *
     * @return int|null
     */
    public function getTaxClassId();

    /**
     * Set tax class id.
     *
     * @param int|null $taxClassId
     * @return $this
     */
    public function setTaxClassId($taxClassId);
}
