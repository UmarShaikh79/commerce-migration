<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api\Data;

/**
 * One place in a company tree.
 */
interface HierarchyInterface
{
    /**
     * Get structure id.
     *
     * @return int|null
     */
    public function getStructureId();

    /**
     * Set structure id.
     *
     * @param int $value
     * @return $this
     */
    public function setStructureId($value);

    /**
     * Get entity id.
     *
     * @return int|null
     */
    public function getEntityId();

    /**
     * Set entity id.
     *
     * @param int $value
     * @return $this
     */
    public function setEntityId($value);

    /**
     * Get entity type.
     *
     * @return string|null
     */
    public function getEntityType();

    /**
     * Set entity type.
     *
     * @param string $value
     * @return $this
     */
    public function setEntityType($value);

    /**
     * Get structure parent id.
     *
     * @return int|null
     */
    public function getStructureParentId();

    /**
     * Set structure parent id.
     *
     * @param int $value
     * @return $this
     */
    public function setStructureParentId($value);
}
