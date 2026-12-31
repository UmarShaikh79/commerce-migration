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
use CommerceMigration\ScheduledContent\Model\ResourceModel\Updates;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;

/**
 * Starts and ends updates when their time comes.
 */
class UpdateRunner
{
    /** @var Updates */
    private Updates $updates;

    /** @var Targets */
    private Targets $targets;

    /** @var DateTime */
    private DateTime $dateTime;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Updates $updates
     * @param Targets $targets
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     */
    public function __construct(Updates $updates, Targets $targets, DateTime $dateTime, LoggerInterface $logger)
    {
        $this->updates = $updates;
        $this->targets = $targets;
        $this->dateTime = $dateTime;
        $this->logger = $logger;
    }

    /**
     * Runs everything that is due.
     *
     * @return int Updates started or ended.
     */
    public function run(): int
    {
        $count = 0;
        foreach ($this->updates->due($this->dateTime->gmtDate()) as $update) {
            $count += $update->status === Update::APPLIED ? $this->end($update) : $this->start($update);
        }

        return $count;
    }

    /**
     * Writes the new values. When one fails, what was written is put back.
     *
     * @param Update $update
     * @return int
     */
    private function start(Update $update): int
    {
        $written = [];
        try {
            foreach ($this->groups($this->updates->changes($update->id)) as $group) {
                $target = $this->targets->get($group[0]->type);
                $old = $target->read($group[0]->entityId, array_column($group, 'field'), $group[0]->storeId);
                foreach ($group as $change) {
                    $change->oldValue = $old[$change->field] ?? null;
                    $this->updates->remember($change->id, $change->oldValue);
                }

                $written[] = $group;
                $target->write($group[0]->entityId, array_column($group, 'value', 'field'), $group[0]->storeId);
            }
        } catch (\Exception $exception) {
            $this->restore($update, $written);

            return $this->fail($update, $exception);
        }

        $update->status = $update->endAt === null ? Update::DONE : Update::APPLIED;
        $this->updates->save($update);

        return 1;
    }

    /**
     * Puts the old values back.
     *
     * @param Update $update
     * @return int
     */
    private function end(Update $update): int
    {
        $failure = $this->restore($update, $this->groups($this->updates->changes($update->id)));
        if ($failure !== null) {
            return $this->fail($update, $failure);
        }

        $update->status = Update::ENDED;
        $this->updates->save($update);

        return 1;
    }

    /**
     * Writes the old values of the groups, each on its own.
     *
     * @param Update $update
     * @param array<int,Change[]> $groups
     * @return \Exception|null The last failure.
     */
    private function restore(Update $update, array $groups): ?\Exception
    {
        $failure = null;
        foreach ($groups as $group) {
            try {
                $this->targets->get($group[0]->type)
                    ->write($group[0]->entityId, array_column($group, 'oldValue', 'field'), $group[0]->storeId);
            } catch (\Exception $exception) {
                $this->logger->error('Old value not restored.', ['update' => $update->id, 'exception' => $exception]);
                $failure = $exception;
            }
        }

        return $failure;
    }

    /**
     * Records why an update did not run.
     *
     * @param Update $update
     * @param \Exception $exception
     * @return int Zero.
     */
    private function fail(Update $update, \Exception $exception): int
    {
        $this->logger->error('Scheduled update failed.', ['update' => $update->id, 'exception' => $exception]);
        $update->status = Update::FAILED;
        $update->message = $exception->getMessage();
        $this->updates->save($update);

        return 0;
    }

    /**
     * Changes of the same thing and store view, written together.
     *
     * @param Change[] $changes
     * @return array<int, Change[]>
     */
    private function groups(array $changes): array
    {
        $groups = [];
        foreach ($changes as $change) {
            $groups[$change->type . ':' . $change->entityId . ':' . $change->storeId][] = $change;
        }

        return array_values($groups);
    }
}
