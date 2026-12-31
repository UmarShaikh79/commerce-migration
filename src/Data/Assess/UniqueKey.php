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
 * One unique key as the database declares it.
 */
final class UniqueKey extends AbstractData
{
    private const TABLE = 'table';
    private const NAME = 'name';
    private const COLUMNS = 'columns';
    private const INDEXES = 'indexes';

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
     * @return string[]|null
     */
    public function getColumns(): ?array
    {
        return $this->get(self::COLUMNS);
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
     * @return string[]|null
     */
    public function getIndexes(): ?array
    {
        return $this->get(self::INDEXES);
    }

    /**
     * @param string[] $indexes
     * @return self
     */
    public function setIndexes(array $indexes): self
    {
        $this->set(self::INDEXES, $indexes);

        return $this;
    }
}
