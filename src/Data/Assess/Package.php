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
 * One package from composer.lock.
 */
final class Package extends AbstractData
{
    private const NAME = 'name';
    private const VERSION = 'version';
    private const TYPE = 'type';
    private const DIST_TYPE = 'dist_type';
    private const REQUIRES = 'requires';
    private const NAMESPACES = 'namespaces';

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->get(self::NAME);
    }

    /**
     * @param string $name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->set(self::NAME, $name);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return $this->get(self::VERSION);
    }

    /**
     * @param string $version
     * @return self
     */
    public function setVersion(string $version): self
    {
        $this->set(self::VERSION, $version);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getType(): ?string
    {
        return $this->get(self::TYPE);
    }

    /**
     * @param string $type
     * @return self
     */
    public function setType(string $type): self
    {
        $this->set(self::TYPE, $type);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDistType(): ?string
    {
        return $this->get(self::DIST_TYPE);
    }

    /**
     * @param string $distType
     * @return self
     */
    public function setDistType(string $distType): self
    {
        $this->set(self::DIST_TYPE, $distType);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getRequires(): ?array
    {
        return $this->get(self::REQUIRES);
    }

    /**
     * @param string[] $requires
     * @return self
     */
    public function setRequires(array $requires): self
    {
        $this->set(self::REQUIRES, $requires);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getNamespaces(): ?array
    {
        return $this->get(self::NAMESPACES);
    }

    /**
     * @param string[] $namespaces
     * @return self
     */
    public function setNamespaces(array $namespaces): self
    {
        $this->set(self::NAMESPACES, $namespaces);

        return $this;
    }
}
