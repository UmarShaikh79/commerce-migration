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
 * Counts for one staged table.
 */
final class VersionCounts extends AbstractData
{
    private const ROWS = 'rows';
    private const IDS = 'ids';
    private const MISMATCHED = 'mismatched';
    private const NOT_LIVE = 'not_live';
    private const MULTIPLE_LIVE = 'multiple_live';
    private const NONE_LIVE = 'none_live';
    private const FUTURE = 'future';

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
    public function getIds(): ?int
    {
        return $this->get(self::IDS);
    }

    /**
     * @param int $ids
     * @return self
     */
    public function setIds(int $ids): self
    {
        $this->set(self::IDS, $ids);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getMismatched(): ?int
    {
        return $this->get(self::MISMATCHED);
    }

    /**
     * @param int $mismatched
     * @return self
     */
    public function setMismatched(int $mismatched): self
    {
        $this->set(self::MISMATCHED, $mismatched);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getNotLive(): ?int
    {
        return $this->get(self::NOT_LIVE);
    }

    /**
     * @param int $notLive
     * @return self
     */
    public function setNotLive(int $notLive): self
    {
        $this->set(self::NOT_LIVE, $notLive);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getMultipleLive(): ?int
    {
        return $this->get(self::MULTIPLE_LIVE);
    }

    /**
     * @param int $multipleLive
     * @return self
     */
    public function setMultipleLive(int $multipleLive): self
    {
        $this->set(self::MULTIPLE_LIVE, $multipleLive);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getNoneLive(): ?int
    {
        return $this->get(self::NONE_LIVE);
    }

    /**
     * @param int $noneLive
     * @return self
     */
    public function setNoneLive(int $noneLive): self
    {
        $this->set(self::NONE_LIVE, $noneLive);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getFuture(): ?int
    {
        return $this->get(self::FUTURE);
    }

    /**
     * @param int $future
     * @return self
     */
    public function setFuture(int $future): self
    {
        $this->set(self::FUTURE, $future);

        return $this;
    }
}
