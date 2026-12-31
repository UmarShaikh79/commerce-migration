<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Service;

use CommerceMigration\Returns\Data\Attribute;
use CommerceMigration\Returns\Exception\ReturnException;
use CommerceMigration\Returns\Model\ResourceModel\Attributes;

/**
 * Checks what was filled in for one line of a return.
 */
class ItemValues
{
    /** @var Attributes */
    private Attributes $attributes;

    /** @var Uploads */
    private Uploads $uploads;

    /**
     * Constructor.
     *
     * @param Attributes $attributes
     * @param Uploads $uploads
     */
    public function __construct(Attributes $attributes, Uploads $uploads)
    {
        $this->attributes = $attributes;
        $this->uploads = $uploads;
    }

    /**
     * The fields the forms show.
     *
     * @return array<string, Attribute>
     */
    public function fields(): array
    {
        return array_filter($this->attributes->all(), static fn (Attribute $field) => $field->visible);
    }

    /**
     * The checked values of a line. "Other" as reason is an empty reason with its own text.
     *
     * @param array<string,mixed> $input
     * @param int|string $line The line's key in the form, to find its uploaded files.
     * @return array<string, string> By code.
     * @throws ReturnException
     */
    public function check(array $input, $line): array
    {
        $values = [];
        $fields = $this->fields();
        $other = isset($fields['reason_other']) && ($input['reason'] ?? '') === 'other';
        foreach ($fields as $code => $field) {
            if ($code === 'reason_other') {
                if (!$other) {
                    continue;
                }
            }

            if ($code === 'reason') {
                if ($other) {
                    continue;
                }
            }

            $value = in_array($field->input, ['image', 'file'], true)
                ? $this->uploads->store($code, $line)
                : trim((string) ($input[$code] ?? ''));
            if ($value === '') {
                if ($field->required) {
                    throw new ReturnException(__('Fill in %1 for each item you return.', $field->label));
                }

                if ($code === 'reason_other') {
                    throw new ReturnException(__('Fill in %1 for each item you return.', $field->label));
                }

                continue;
            }

            $this->assertValid($field, $value);
            $values[$code] = $value;
        }

        return $values;
    }

    /**
     * Stores checked values.
     *
     * @param int $itemId
     * @param array<string,string> $values
     * @return void
     */
    public function save(int $itemId, array $values): void
    {
        $fields = $this->attributes->all();
        foreach ($values as $code => $value) {
            $this->attributes->save($itemId, $fields[$code], $value);
        }
    }

    /**
     * The values of a line as a person reads them.
     *
     * @param int $itemId
     * @return array<string, array{label: string, text: string, file: bool}> By code.
     */
    public function shown(int $itemId): array
    {
        $values = $this->attributes->values($itemId);
        $shown = [];
        foreach ($this->attributes->all() as $code => $field) {
            if (!isset($values[$code])) {
                continue;
            }

            $text = $values[$code];
            if ($field->input === 'select') {
                $text = $field->options[$text] ?? '';
            }

            if ($field->input === 'boolean') {
                $text = (string) ($text ? __('Yes') : __('No'));
            }

            if ($field->input === 'date') {
                $text = substr($text, 0, 10);
            }

            $shown[$code] = [
                'label' => $field->label,
                'text' => $text,
                'file' => in_array($field->input, ['image', 'file'], true),
            ];
        }

        return $shown;
    }

    /**
     * A choice has to be one of the choices, a date a date.
     *
     * @param Attribute $field
     * @param string $value
     * @return void
     * @throws ReturnException
     */
    private function assertValid(Attribute $field, string $value): void
    {
        $badChoice = $field->input === 'select' && !isset($field->options[$value]);
        $badDate = $field->input === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);
        if ($badChoice) {
            throw new ReturnException(__('%1 is not valid.', $field->label));
        }

        if ($badDate) {
            throw new ReturnException(__('%1 is not valid.', $field->label));
        }
    }
}
