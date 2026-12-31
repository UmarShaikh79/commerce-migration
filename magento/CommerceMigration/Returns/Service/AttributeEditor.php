<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Service;

use CommerceMigration\Returns\Exception\ReturnException;
use CommerceMigration\Returns\Model\ResourceModel\Attributes;

/**
 * Changes the fields of a return line from the admin form.
 */
class AttributeEditor
{
    private const INPUTS = ['text', 'textarea', 'select', 'boolean', 'date', 'image'];

    /** @var Attributes */
    private Attributes $attributes;

    /**
     * Constructor.
     *
     * @param Attributes $attributes
     */
    public function __construct(Attributes $attributes)
    {
        $this->attributes = $attributes;
    }

    /**
     * A new field, or the changed label, choices and switches of an existing one.
     *
     * @param array<string,mixed> $form
     * @return void
     * @throws ReturnException
     */
    public function save(array $form): void
    {
        $label = trim((string) ($form['label'] ?? ''));
        if ($label === '') {
            throw new ReturnException(__('Enter a label.'));
        }

        $attributeId = (int) ($form['attribute_id'] ?? 0);
        if ($attributeId === 0) {
            $this->add($form, $label);

            return;
        }

        $this->attributes->update($attributeId, $label, !empty($form['visible']), !empty($form['required']));
        foreach ((array) ($form['options'] ?? []) as $optionId => $name) {
            if (!empty($form['delete'][$optionId])) {
                $this->attributes->deleteOption($attributeId, (int) $optionId);
                continue;
            }

            if (trim((string) $name) !== '') {
                $this->attributes->saveOption($attributeId, (int) $optionId, trim((string) $name));
            }
        }

        if (trim((string) ($form['new_option'] ?? '')) !== '') {
            $this->attributes->saveOption($attributeId, 0, trim((string) $form['new_option']));
        }
    }

    /**
     * Adds a field.
     *
     * @param array<string,mixed> $form
     * @param string $label
     * @return void
     * @throws ReturnException
     */
    private function add(array $form, string $label): void
    {
        $code = (string) ($form['code'] ?? '');
        $input = (string) ($form['input'] ?? '');
        if (!preg_match('/^[a-z][a-z0-9_]{0,59}$/', $code)) {
            throw new ReturnException(__('Enter a new code of small letters, digits and underscores.'));
        }

        if (isset($this->attributes->all()[$code])) {
            throw new ReturnException(__('Enter a new code of small letters, digits and underscores.'));
        }

        if (!in_array($input, self::INPUTS, true)) {
            throw new ReturnException(__('Choose the kind of field.'));
        }

        $this->attributes->add($code, $label, $input, !empty($form['required']));
    }
}
