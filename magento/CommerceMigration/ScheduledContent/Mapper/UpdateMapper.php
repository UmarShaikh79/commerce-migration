<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Mapper;

use CommerceMigration\ScheduledContent\Data\Change;
use CommerceMigration\ScheduledContent\Data\Update;

/**
 * Turns stored rows into updates and changes.
 */
class UpdateMapper
{
    /**
     * One update.
     *
     * @param array<string,mixed> $row
     * @return Update
     */
    public function update(array $row): Update
    {
        $update = new Update();
        $update->id = (int) $row['update_id'];
        $update->name = (string) $row['name'];
        $update->description = (string) ($row['description'] ?? '');
        $update->startAt = (string) $row['start_at'];
        $update->endAt = empty($row['end_at']) ? null : (string) $row['end_at'];
        $update->status = (string) $row['status'];
        $update->message = (string) ($row['message'] ?? '');

        return $update;
    }

    /**
     * One change.
     *
     * @param array<string,mixed> $row
     * @return Change
     */
    public function change(array $row): Change
    {
        $change = new Change();
        $change->id = (int) ($row['change_id'] ?? 0);
        $change->updateId = (int) $row['update_id'];
        $change->type = (string) $row['entity_type'];
        $change->entityId = (int) $row['entity_id'];
        $change->storeId = (int) $row['store_id'];
        $change->field = (string) $row['field'];
        $change->value = isset($row['value']) ? (string) $row['value'] : null;
        $change->oldValue = isset($row['old_value']) ? (string) $row['old_value'] : null;

        return $change;
    }
}
