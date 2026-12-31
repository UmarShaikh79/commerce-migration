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
 * How often a unique key is broken.
 */
final class DuplicateCount extends AbstractData
{
    private const KEYS = 'keys';
    private const EXTRA_ROWS = 'extra_rows';

    /**
     * @return int|null
     */
    public function getKeys(): ?int
    {
        return $this->get(self::KEYS);
    }

    /**
     * @param int $keys
     * @return self
     */
    public function setKeys(int $keys): self
    {
        $this->set(self::KEYS, $keys);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getExtraRows(): ?int
    {
        return $this->get(self::EXTRA_ROWS);
    }

    /**
     * @param int $extraRows
     * @return self
     */
    public function setExtraRows(int $extraRows): self
    {
        $this->set(self::EXTRA_ROWS, $extraRows);

        return $this;
    }
}
