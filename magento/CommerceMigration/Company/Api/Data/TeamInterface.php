<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api\Data;

/**
 * A team of a company.
 */
interface TeamInterface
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
     * @param int $value
     * @return $this
     */
    public function setId($value);

    /**
     * Get name.
     *
     * @return string|null
     */
    public function getName();

    /**
     * Set name.
     *
     * @param string $value
     * @return $this
     */
    public function setName($value);

    /**
     * Get description.
     *
     * @return string|null
     */
    public function getDescription();

    /**
     * Set description.
     *
     * @param string $value
     * @return $this
     */
    public function setDescription($value);
}
