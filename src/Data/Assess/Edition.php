<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Assess;

use CommerceMigration\Data\AbstractData;

/**
 * Which installed packages and modules belong to Commerce or B2B.
 */
final class Edition extends AbstractData
{
    private const TARGET_PACKAGES = 'target_packages';
    private const BASE_ONLY_PACKAGES = 'base_only_packages';
    private const COMMERCE_PACKAGES = 'commerce_packages';
    private const B2B_PACKAGES = 'b2b_packages';
    private const COMMERCE_MODULES = 'commerce_modules';

    /**
     * @return string[]|null
     */
    public function getTargetPackages(): ?array
    {
        return $this->get(self::TARGET_PACKAGES);
    }

    /**
     * @param string[] $targetPackages
     * @return self
     */
    public function setTargetPackages(array $targetPackages): self
    {
        $this->set(self::TARGET_PACKAGES, $targetPackages);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getBaseOnlyPackages(): ?array
    {
        return $this->get(self::BASE_ONLY_PACKAGES);
    }

    /**
     * @param string[] $baseOnlyPackages
     * @return self
     */
    public function setBaseOnlyPackages(array $baseOnlyPackages): self
    {
        $this->set(self::BASE_ONLY_PACKAGES, $baseOnlyPackages);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getCommercePackages(): ?array
    {
        return $this->get(self::COMMERCE_PACKAGES);
    }

    /**
     * @param string[] $commercePackages
     * @return self
     */
    public function setCommercePackages(array $commercePackages): self
    {
        $this->set(self::COMMERCE_PACKAGES, $commercePackages);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getB2bPackages(): ?array
    {
        return $this->get(self::B2B_PACKAGES);
    }

    /**
     * @param string[] $b2bPackages
     * @return self
     */
    public function setB2bPackages(array $b2bPackages): self
    {
        $this->set(self::B2B_PACKAGES, $b2bPackages);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getCommerceModules(): ?array
    {
        return $this->get(self::COMMERCE_MODULES);
    }

    /**
     * @param string[] $commerceModules
     * @return self
     */
    public function setCommerceModules(array $commerceModules): self
    {
        $this->set(self::COMMERCE_MODULES, $commerceModules);

        return $this;
    }
}
