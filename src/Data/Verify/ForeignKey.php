<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Verify;

use CommerceMigration\Data\AbstractData;

/**
 * One foreign key as declared in the source.
 */
final class ForeignKey extends AbstractData
{
    private const TABLE = 'table';
    private const NAME = 'name';
    private const PARENT = 'parent';
    private const COLUMNS = 'columns';
    private const PARENT_COLUMNS = 'parent_columns';

    /**
     * @return string|null
     */
    public function getTable(): ?string
    {
        return $this->get(self::TABLE);
    }

    /**
     * @param string $table
     * @return self
     */
    public function setTable(string $table): self
    {
        $this->set(self::TABLE, $table);

        return $this;
    }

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
    public function getParent(): ?string
    {
        return $this->get(self::PARENT);
    }

    /**
     * @param string $parent
     * @return self
     */
    public function setParent(string $parent): self
    {
        $this->set(self::PARENT, $parent);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getColumns(): array
    {
        return $this->get(self::COLUMNS) ?? [];
    }

    /**
     * @param string[] $columns
     * @return self
     */
    public function setColumns(array $columns): self
    {
        $this->set(self::COLUMNS, $columns);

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
     * @param string[] $parentColumns
     * @return self
     */
    public function setParentColumns(array $parentColumns): self
    {
        $this->set(self::PARENT_COLUMNS, $parentColumns);

        return $this;
    }
}
