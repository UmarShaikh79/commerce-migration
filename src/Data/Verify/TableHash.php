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
 * What one table holds, as a count and a digest that does not depend on row order.
 */
final class TableHash extends AbstractData
{
    private const TABLE = 'table';
    private const ROWS = 'rows';
    private const HASHED = 'hashed';
    private const DIGEST = 'digest';
    private const HIGHEST_ID = 'highest_id';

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
     * @return int|null
     */
    public function getRows(): ?int
    {
        return $this->get(self::ROWS);
    }

    /**
     * @param int $rows
     * @return self
     */
    public function setRows(int $rows): self
    {
        $this->set(self::ROWS, $rows);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getHashed(): ?int
    {
        return $this->get(self::HASHED);
    }

    /**
     * @param int $hashed
     * @return self
     */
    public function setHashed(int $hashed): self
    {
        $this->set(self::HASHED, $hashed);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDigest(): ?string
    {
        return $this->get(self::DIGEST);
    }

    /**
     * @param string $digest
     * @return self
     */
    public function setDigest(string $digest): self
    {
        $this->set(self::DIGEST, $digest);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getHighestId(): ?string
    {
        return $this->get(self::HIGHEST_ID);
    }

    /**
     * @param string $highestId
     * @return self
     */
    public function setHighestId(string $highestId): self
    {
        $this->set(self::HIGHEST_ID, $highestId);

        return $this;
    }
}
