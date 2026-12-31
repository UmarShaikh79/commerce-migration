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
 * One assessment rule loaded from rules/.
 */
final class AssessRule extends AbstractData
{
    private const ID = 'id';
    private const FINDING_CLASS = 'finding_class';
    private const DESCRIPTION = 'description';
    private const PAGE = 'page';
    private const STATUS = 'status';
    private const WHEN = 'when';
    private const ACTION = 'action';
    private const CHECK = 'check';
    private const GAP = 'gap';

    /**
     * @return string|null
     */
    public function getId(): ?string
    {
        return $this->get(self::ID);
    }

    /**
     * @param string $id
     * @return self
     */
    public function setId(string $id): self
    {
        $this->set(self::ID, $id);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getFindingClass(): ?string
    {
        return $this->get(self::FINDING_CLASS);
    }

    /**
     * @param string $findingClass
     * @return self
     */
    public function setFindingClass(string $findingClass): self
    {
        $this->set(self::FINDING_CLASS, $findingClass);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return $this->get(self::DESCRIPTION);
    }

    /**
     * @param string $description
     * @return self
     */
    public function setDescription(string $description): self
    {
        $this->set(self::DESCRIPTION, $description);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPage(): ?string
    {
        return $this->get(self::PAGE);
    }

    /**
     * @param string $page
     * @return self
     */
    public function setPage(string $page): self
    {
        $this->set(self::PAGE, $page);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getStatus(): ?string
    {
        return $this->get(self::STATUS);
    }

    /**
     * @param string $status
     * @return self
     */
    public function setStatus(string $status): self
    {
        $this->set(self::STATUS, $status);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getWhen(): ?string
    {
        return $this->get(self::WHEN);
    }

    /**
     * @param string $when
     * @return self
     */
    public function setWhen(string $when): self
    {
        $this->set(self::WHEN, $when);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getAction(): ?string
    {
        return $this->get(self::ACTION);
    }

    /**
     * @param string $action
     * @return self
     */
    public function setAction(string $action): self
    {
        $this->set(self::ACTION, $action);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getCheck(): ?string
    {
        return $this->get(self::CHECK);
    }

    /**
     * @param string $check
     * @return self
     */
    public function setCheck(string $check): self
    {
        $this->set(self::CHECK, $check);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getGap(): ?string
    {
        return $this->get(self::GAP);
    }

    /**
     * @param string $gap
     * @return self
     */
    public function setGap(string $gap): self
    {
        $this->set(self::GAP, $gap);

        return $this;
    }
}
