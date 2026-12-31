<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service\Target;

use CommerceMigration\ScheduledContent\Data\Field;
use CommerceMigration\ScheduledContent\Exception\ChangeException;

/**
 * One kind of thing that changes can be scheduled for.
 */
interface TargetInterface
{
    /**
     * What the admin calls this kind.
     *
     * @return string
     */
    public function label(): string;

    /**
     * How to name one: the hint of the admin's input.
     *
     * @return string
     */
    public function referenceHint(): string;

    /**
     * The id of the one the admin means.
     *
     * @param string $reference
     * @return int
     * @throws ChangeException
     */
    public function find(string $reference): int;

    /**
     * Its name.
     *
     * @param int $entityId
     * @return string
     */
    public function name(int $entityId): string;

    /**
     * The fields that can be changed, by code.
     *
     * @return array<string, Field>
     */
    public function fields(): array;

    /**
     * Whether a store view can have its own value.
     *
     * @return bool
     */
    public function hasStoreValues(): bool;

    /**
     * The current values.
     *
     * @param int $entityId
     * @param string[] $fields
     * @param int $storeId
     * @return array<string, string|null>
     * @throws ChangeException
     */
    public function read(int $entityId, array $fields, int $storeId): array;

    /**
     * Writes new values.
     *
     * @param int $entityId
     * @param array<string,string|null> $values
     * @param int $storeId
     * @return void
     * @throws \Exception
     */
    public function write(int $entityId, array $values, int $storeId): void;
}
