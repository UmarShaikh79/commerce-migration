<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Safety;

use CommerceMigration\Data\AbstractData;

/**
 * One configuration value, from the database or locked in a configuration file.
 */
final class SettingEntry extends AbstractData
{
    private const SCOPE = 'scope';
    private const SCOPE_KEY = 'scopeKey';
    private const PATH = 'path';
    private const VALUE = 'value';
    private const LOCKED = 'locked';
    private const PLAIN = 'plain';

    /**
     * @return string|null
     */
    public function getScope(): ?string
    {
        return $this->get(self::SCOPE);
    }

    /**
     * @param string|null $scope
     * @return self
     */
    public function setScope(?string $scope): self
    {
        $this->set(self::SCOPE, $scope);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getScopeKey(): ?string
    {
        return $this->get(self::SCOPE_KEY);
    }

    /**
     * @param string|null $scopeKey
     * @return self
     */
    public function setScopeKey(?string $scopeKey): self
    {
        $this->set(self::SCOPE_KEY, $scopeKey);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPath(): ?string
    {
        return $this->get(self::PATH);
    }

    /**
     * @param string|null $path
     * @return self
     */
    public function setPath(?string $path): self
    {
        $this->set(self::PATH, $path);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getValue(): ?string
    {
        return $this->get(self::VALUE);
    }

    /**
     * @param string|null $value
     * @return self
     */
    public function setValue(?string $value): self
    {
        $this->set(self::VALUE, $value);

        return $this;
    }

    /**
     * @return bool|null
     */
    public function getLocked(): ?bool
    {
        return $this->get(self::LOCKED);
    }

    /**
     * @param bool|null $locked
     * @return self
     */
    public function setLocked(?bool $locked): self
    {
        $this->set(self::LOCKED, $locked);

        return $this;
    }

    /**
     * @return string|null The readable form of an encrypted value. Never saved or printed.
     */
    public function getPlain(): ?string
    {
        return $this->get(self::PLAIN);
    }

    /**
     * @param string|null $plain
     * @return self
     */
    public function setPlain(?string $plain): self
    {
        $this->set(self::PLAIN, $plain);

        return $this;
    }
}
