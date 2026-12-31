<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Convert;

use CommerceMigration\Data\AbstractData;

/**
 * One key or index of a table: primary, unique, index or foreign.
 */
final class TableKey extends AbstractData
{
    public const PRIMARY = 'primary';
    public const UNIQUE = 'unique';
    public const INDEX = 'index';
    public const FOREIGN = 'foreign';

    private const TABLE = 'table';
    private const NAME = 'name';
    private const TYPE = 'type';
    private const COLUMNS = 'columns';
    private const PARENT = 'parent';
    private const PARENT_COLUMNS = 'parent_columns';
    private const ON_DELETE = 'on_delete';

    /**
     * Returns the table.
     */
    public function getTable(): string
    {
        return $this->get(self::TABLE);
    }

    /**
     * Sets the table.
     */
    public function setTable(string $table): self
    {
        $this->set(self::TABLE, $table);

        return $this;
    }

    /**
     * Returns the name.
     */
    public function getName(): string
    {
        return $this->get(self::NAME);
    }

    /**
     * Sets the name.
     */
    public function setName(string $name): self
    {
        $this->set(self::NAME, $name);

        return $this;
    }

    /**
     * Returns the type.
     */
    public function getType(): string
    {
        return $this->get(self::TYPE);
    }

    /**
     * Sets the type.
     */
    public function setType(string $type): self
    {
        $this->set(self::TYPE, $type);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getColumns(): array
    {
        return $this->get(self::COLUMNS);
    }

    /**
     * Sets the columns.
     */
    public function setColumns(array $columns): self
    {
        $this->set(self::COLUMNS, $columns);

        return $this;
    }

    /**
     * Returns the parent.
     */
    public function getParent(): string
    {
        return $this->get(self::PARENT) ?? '';
    }

    /**
     * Sets the parent.
     */
    public function setParent(string $parent): self
    {
        $this->set(self::PARENT, $parent);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getParentColumns(): array
    {
        return $this->get(self::PARENT_COLUMNS) ?? [];
    }

    /**
     * Sets the parent columns.
     */
    public function setParentColumns(array $columns): self
    {
        $this->set(self::PARENT_COLUMNS, $columns);

        return $this;
    }

    /**
     * Returns the on delete.
     */
    public function getOnDelete(): string
    {
        return $this->get(self::ON_DELETE) ?? '';
    }

    /**
     * Sets the on delete.
     */
    public function setOnDelete(string $onDelete): self
    {
        $this->set(self::ON_DELETE, $onDelete);

        return $this;
    }

    /**
     * To array.
     */
    public function toArray(): array
    {
        return [
            self::TABLE => $this->getTable(),
            self::NAME => $this->getName(),
            self::TYPE => $this->getType(),
            self::COLUMNS => $this->getColumns(),
            self::PARENT => $this->getParent(),
            self::PARENT_COLUMNS => $this->getParentColumns(),
            self::ON_DELETE => $this->getOnDelete(),
        ];
    }
}
