<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service;

use CommerceMigration\ScheduledContent\Data\Change;
use CommerceMigration\ScheduledContent\Data\Update;
use CommerceMigration\ScheduledContent\Exception\ChangeException;
use CommerceMigration\ScheduledContent\Model\ResourceModel\Updates;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * What the admin may do with an update.
 */
class UpdateEditor
{
    /** @var Updates */
    private Updates $updates;

    /** @var Targets */
    private Targets $targets;

    /** @var OverlapCheck */
    private OverlapCheck $overlap;

    /** @var ValueCheck */
    private ValueCheck $values;

    /** @var DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param Updates $updates
     * @param Targets $targets
     * @param OverlapCheck $overlap
     * @param ValueCheck $values
     * @param DateTime $dateTime
     */
    public function __construct(
        Updates $updates,
        Targets $targets,
        OverlapCheck $overlap,
        ValueCheck $values,
        DateTime $dateTime
    ) {
        $this->updates = $updates;
        $this->targets = $targets;
        $this->overlap = $overlap;
        $this->values = $values;
        $this->dateTime = $dateTime;
    }

    /**
     * Saves name and times. A running update keeps its start.
     *
     * @param int $updateId Zero for a new one.
     * @param string $name
     * @param string $description
     * @param string $start UTC.
     * @param string|null $end UTC.
     * @return int
     * @throws ChangeException
     */
    public function save(int $updateId, string $name, string $description, string $start, ?string $end): int
    {
        $update = $updateId === 0 ? new Update() : $this->open($updateId);
        $now = $this->dateTime->gmtDate();
        $startMoved = $update->isWaiting() && $start !== $update->startAt;
        if (trim($name) === '') {
            throw new ChangeException(__('Give the update a name.'));
        }

        if ($startMoved) {
            if ($start <= $now) {
                throw new ChangeException(__('The start must be in the future.'));
            }
        }

        $update->startAt = $update->isWaiting() ? $start : $update->startAt;
        if ($end !== null) {
            if ($end <= $update->startAt) {
                throw new ChangeException(__('The end must be in the future and after the start.'));
            }

            if ($end <= $now) {
                throw new ChangeException(__('The end must be in the future and after the start.'));
            }
        }

        if (!$update->isWaiting()) {
            if ($end === null) {
                throw new ChangeException(__('A running update needs an end.'));
            }
        }

        $update->name = trim($name);
        $update->description = trim($description);
        $update->endAt = $end;
        if ($update->id !== 0) {
            foreach ($this->updates->changes($update->id) as $change) {
                $this->overlap->assertFree($update, $change);
            }
        }

        return $this->updates->save($update);
    }

    /**
     * Adds or replaces one change of an update that has not started.
     *
     * @param int $updateId
     * @param string $type
     * @param string $reference
     * @param int $storeId
     * @param string $field
     * @param string $value Empty empties the field, or in a store view goes back to the default.
     * @return void
     * @throws ChangeException
     */
    public function addChange(
        int $updateId,
        string $type,
        string $reference,
        int $storeId,
        string $field,
        string $value
    ): void {
        $update = $this->waiting($updateId);
        $target = $this->targets->get($type);
        $known = $target->fields()[$field] ?? null;
        if ($known === null) {
            throw new ChangeException(__('Choose a field.'));
        }

        $change = new Change();
        $change->updateId = $update->id;
        $change->type = $type;
        $change->entityId = $target->find(trim($reference));
        $change->storeId = $target->hasStoreValues() ? $storeId : 0;
        $change->field = $field;
        $this->values->assertFits($known, $value, $change->storeId);
        $change->value = $value === '' ? null : $value;
        $this->overlap->assertFree($update, $change);
        $this->updates->saveChange($change);
    }

    /**
     * Removes one change of an update that has not started.
     *
     * @param int $updateId
     * @param int $changeId
     * @return void
     * @throws ChangeException
     */
    public function removeChange(int $updateId, int $changeId): void
    {
        $this->waiting($updateId);
        $this->updates->deleteChange($updateId, $changeId);
    }

    /**
     * Removes an update that is not running.
     *
     * @param int $updateId
     * @return void
     * @throws ChangeException
     */
    public function delete(int $updateId): void
    {
        $update = $this->updates->find($updateId);
        if ($update !== null) {
            if ($update->status === Update::APPLIED) {
                throw new ChangeException(__('This update is running. Give it an end first.'));
            }
        }

        $this->updates->delete($updateId);
    }

    /**
     * An update that can still be changed.
     *
     * @param int $updateId
     * @return Update
     * @throws ChangeException
     */
    private function open(int $updateId): Update
    {
        $update = $this->updates->find($updateId);
        if ($update === null) {
            throw new ChangeException(__('This update is finished or gone.'));
        }

        if (!$update->isOpen()) {
            throw new ChangeException(__('This update is finished or gone.'));
        }

        return $update;
    }

    /**
     * An update that has not started.
     *
     * @param int $updateId
     * @return Update
     * @throws ChangeException
     */
    private function waiting(int $updateId): Update
    {
        $update = $this->open($updateId);
        if (!$update->isWaiting()) {
            throw new ChangeException(__('This update has started, so its changes are fixed.'));
        }

        return $update;
    }
}
