<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Component;

use CommerceMigration\Data\AbstractData;

/**
 * One Commerce or B2B feature that Open Source does not have.
 */
final class Component extends AbstractData
{
    private const ID = 'id';
    private const STATUS = 'status';
    private const BLOCKER = 'blocker';
    private const TABLES = 'tables';
    private const USED_WHEN = 'used_when';

    public function getId(): string
    {
        return $this->get(self::ID) ?? '';
    }

    public function setId(string $id): self
    {
        $this->set(self::ID, $id);

        return $this;
    }

    public function getStatus(): string
    {
        return $this->get(self::STATUS) ?? '';
    }

    public function setStatus(string $status): self
    {
        $this->set(self::STATUS, $status);

        return $this;
    }

    public function isBlocker(): bool
    {
        return $this->get(self::BLOCKER) ?? false;
    }

    public function setBlocker(bool $blocker): self
    {
        $this->set(self::BLOCKER, $blocker);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getTables(): array
    {
        return $this->get(self::TABLES) ?? [];
    }

    public function setTables(array $tables): self
    {
        $this->set(self::TABLES, $tables);

        return $this;
    }

    /**
     * @return array<int, array<string, string>> Signs of real use. None means any row counts as use.
     */
    public function getUsedWhen(): array
    {
        return $this->get(self::USED_WHEN) ?? [];
    }

    public function setUsedWhen(array $signs): self
    {
        $this->set(self::USED_WHEN, $signs);

        return $this;
    }
}
