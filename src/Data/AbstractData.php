<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data;

/**
 * Field storage shared by the data classes.
 */
abstract class AbstractData
{
    /** @var array<string, mixed> */
    private array $data = [];

    protected function get(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    protected function set(string $field, mixed $value): void
    {
        $this->data[$field] = $value;
    }
}
