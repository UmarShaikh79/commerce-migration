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
use Magento\Framework\Model\AbstractModel;

/**
 * Things saved as one record: pages, blocks and price rules.
 */
abstract class ModelTarget implements TargetInterface
{
    /**
     * A new, empty record.
     *
     * @return AbstractModel
     */
    abstract protected function create(): AbstractModel;

    /**
     * @inheritDoc
     */
    public function find(string $reference): int
    {
        return (int) $this->load((int) $reference)->getId();
    }

    /**
     * @inheritDoc
     */
    public function name(int $entityId): string
    {
        $model = $this->create()->load($entityId);

        return (string) ($model->getData('title') ?: $model->getData('name') ?: $entityId);
    }

    /**
     * @inheritDoc
     */
    public function hasStoreValues(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function read(int $entityId, array $fields, int $storeId): array
    {
        $model = $this->load($entityId);
        $values = [];
        foreach ($fields as $code) {
            $this->assertField($code);
            $value = $model->getData($code);
            $values[$code] = $value === null ? null : (string) $value;
        }

        return $values;
    }

    /**
     * @inheritDoc
     */
    public function write(int $entityId, array $values, int $storeId): void
    {
        $model = $this->load($entityId);
        foreach ($values as $code => $value) {
            $this->assertField($code);
            $model->setData($code, $value);
        }

        $model->save();
    }

    /**
     * The record.
     *
     * @param int $entityId
     * @return AbstractModel
     * @throws ChangeException
     */
    protected function load(int $entityId): AbstractModel
    {
        $model = $this->create()->load($entityId);
        if (!$model->getId()) {
            throw new ChangeException(__('%1 %2 no longer exists.', $this->label(), $entityId));
        }

        return $model;
    }

    /**
     * A list of yes and no.
     *
     * @param string $code
     * @param string $label
     * @return Field
     */
    protected function yesNo(string $code, string $label): Field
    {
        return new Field($code, $label, 'select', [
            ['value' => '1', 'label' => (string) __('Yes')],
            ['value' => '0', 'label' => (string) __('No')],
        ], true);
    }

    /**
     * Only listed fields are written.
     *
     * @param string $code
     * @return void
     * @throws ChangeException
     */
    private function assertField(string $code): void
    {
        if (!isset($this->fields()[$code])) {
            throw new ChangeException(__('The field %1 cannot be scheduled.', $code));
        }
    }
}
