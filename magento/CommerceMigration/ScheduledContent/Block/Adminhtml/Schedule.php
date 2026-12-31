<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Block\Adminhtml;

use CommerceMigration\ScheduledContent\Data\Change;
use CommerceMigration\ScheduledContent\Data\Update;
use CommerceMigration\ScheduledContent\Model\ResourceModel\Updates;
use CommerceMigration\ScheduledContent\Service\Clock;
use CommerceMigration\ScheduledContent\Service\Targets;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Store\Model\System\Store as SystemStore;

/**
 * What the two schedule screens show.
 */
class Schedule extends Template
{
    /** @var Updates */
    private Updates $updates;

    /** @var Targets */
    private Targets $targets;

    /** @var Clock */
    private Clock $clock;

    /** @var SystemStore */
    private SystemStore $stores;

    /** @var Update|null */
    private ?Update $current = null;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Updates $updates
     * @param Targets $targets
     * @param Clock $clock
     * @param SystemStore $stores
     * @param array $data
     */
    public function __construct(
        Context $context,
        Updates $updates,
        Targets $targets,
        Clock $clock,
        SystemStore $stores,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->updates = $updates;
        $this->targets = $targets;
        $this->clock = $clock;
        $this->stores = $stores;
    }

    /**
     * The stored updates.
     *
     * @return Update[]
     */
    public function getUpdates(): array
    {
        return $this->updates->all();
    }

    /**
     * The update being edited, or an empty one.
     *
     * @return Update
     */
    public function getCurrent(): Update
    {
        if ($this->current === null) {
            $found = $this->updates->find((int) $this->getRequest()->getParam('update_id'));
            $this->current = $found ?? new Update();
        }

        return $this->current;
    }

    /**
     * The changes of the update being edited.
     *
     * @return Change[]
     */
    public function getChanges(): array
    {
        $updateId = $this->getCurrent()->id;

        return $updateId === 0 ? [] : $this->updates->changes($updateId);
    }

    /**
     * A stored time in the admin's zone.
     *
     * @param string|null $utc
     * @return string
     */
    public function local(?string $utc): string
    {
        return $this->clock->toLocal($utc);
    }

    /**
     * A stored time as a datetime input wants it.
     *
     * @param string|null $utc
     * @return string
     */
    public function inputTime(?string $utc): string
    {
        return $this->clock->toLocal($utc, 'Y-m-d\TH:i');
    }

    /**
     * The admin's time zone.
     *
     * @return string
     */
    public function getZone(): string
    {
        return $this->clock->zone();
    }

    /**
     * The kinds with their fields, for the form and its script.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getTypes(): array
    {
        $types = [];
        foreach ($this->targets->all() as $code => $target) {
            $types[$code] = [
                'label' => $target->label(),
                'hint' => $target->referenceHint(),
                'perStore' => $target->hasStoreValues(),
                'fields' => array_values($target->fields()),
            ];
        }

        return $types;
    }

    /**
     * Store views to choose from.
     *
     * @return array<int, string>
     */
    public function getStoreViews(): array
    {
        $views = [0 => (string) __('All Store Views')];
        foreach ($this->stores->getStoreCollection() as $store) {
            $views[(int) $store->getId()] = (string) $store->getName();
        }

        return $views;
    }

    /**
     * What a change is about, in words.
     *
     * @param Change $change
     * @return string[] Kind, which one, store view, field.
     */
    public function describe(Change $change): array
    {
        $target = $this->targets->get($change->type);
        $fields = $target->fields();
        $views = $this->getStoreViews();

        return [
            $target->label(),
            $target->name($change->entityId),
            $views[$change->storeId] ?? (string) $change->storeId,
            isset($fields[$change->field]) ? $fields[$change->field]->label : $change->field,
        ];
    }

    /**
     * A value as the admin knows it: the option's name for a list.
     *
     * @param Change $change
     * @return string
     */
    public function displayValue(Change $change): string
    {
        if ($change->value === null) {
            return $change->storeId === 0 ? (string) __('(empty)') : (string) __('(default)');
        }

        $fields = $this->targets->get($change->type)->fields();
        foreach (isset($fields[$change->field]) ? $fields[$change->field]->options : [] as $option) {
            if ($option['value'] === $change->value) {
                return $option['label'];
            }
        }

        return mb_strimwidth($change->value, 0, 120, '...');
    }
}
