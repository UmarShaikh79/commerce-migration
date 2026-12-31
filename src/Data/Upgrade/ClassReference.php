<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Upgrade;

use CommerceMigration\Data\AbstractData;

/**
 * A class one attribute names.
 */
final class ClassReference extends AbstractData
{
    private const TABLE = 'table';
    private const COLUMN = 'column';
    private const ATTRIBUTE_ID = 'attribute_id';
    private const CLASS_NAME = 'class_name';
    private const INPUT = 'input';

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
    public function getColumn(): ?string
    {
        return $this->get(self::COLUMN);
    }

    /**
     * @param string $column
     * @return self
     */
    public function setColumn(string $column): self
    {
        $this->set(self::COLUMN, $column);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getAttributeId(): ?int
    {
        return $this->get(self::ATTRIBUTE_ID);
    }

    /**
     * @param int $attributeId
     * @return self
     */
    public function setAttributeId(int $attributeId): self
    {
        $this->set(self::ATTRIBUTE_ID, $attributeId);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getClassName(): ?string
    {
        return $this->get(self::CLASS_NAME);
    }

    /**
     * @param string $className
     * @return self
     */
    public function setClassName(string $className): self
    {
        $this->set(self::CLASS_NAME, $className);

        return $this;
    }

    /**
     * @return string|null The attribute's input type, set for source models only.
     */
    public function getInput(): ?string
    {
        return $this->get(self::INPUT);
    }

    /**
     * @param string $input
     * @return self
     */
    public function setInput(string $input): self
    {
        $this->set(self::INPUT, $input);

        return $this;
    }
}
