<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Data;

/**
 * A field that can be changed, and how to ask for its value.
 */
class Field
{
    /** @var string */
    public string $code;

    /** @var string */
    public string $label;

    /** @var string */
    public string $input;

    /** @var bool Whether it may be left without a value. */
    public bool $required;

    /** @var array<int, array{value: string, label: string}> */
    public array $options;

    /**
     * Constructor.
     *
     * @param string $code
     * @param string $label
     * @param string $input text, number, textarea, select or date.
     * @param array<int,array{value:string,label:string}> $options
     * @param bool $required
     */
    public function __construct(
        string $code,
        string $label,
        string $input = 'text',
        array $options = [],
        bool $required = false
    ) {
        $this->code = $code;
        $this->label = $label;
        $this->input = $input;
        $this->options = $options;
        $this->required = $required;
    }
}
