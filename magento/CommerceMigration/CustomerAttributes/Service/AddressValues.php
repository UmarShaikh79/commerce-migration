<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Service;

use Magento\Framework\DataObject;

/**
 * Reads and writes custom values on quote, order and customer addresses.
 */
class AddressValues
{
    /** @var AttributeCodes */
    private AttributeCodes $codes;

    /**
     * Constructor.
     *
     * @param AttributeCodes $codes
     */
    public function __construct(AttributeCodes $codes)
    {
        $this->codes = $codes;
    }

    /**
     * The value of one attribute, however the address holds it, or null when it has none.
     *
     * @param object $address
     * @param string $code
     * @return string|null
     */
    public function read(object $address, string $code): ?string
    {
        $custom = method_exists($address, 'getCustomAttribute') ? $address->getCustomAttribute($code) : null;
        $value = $custom !== null ? $custom->getValue() : null;
        if ($value === null) {
            if ($address instanceof DataObject) {
                $value = $address->getData($code);
            }
        }

        return $value === null ? null : $this->flatten($value);
    }

    /**
     * Copy every custom address value from one address to another.
     *
     * @param object $from
     * @param object $to
     * @return void
     */
    public function copy(object $from, object $to): void
    {
        foreach ($this->codes->address() as $code) {
            $value = $this->read($from, $code);
            if ($value !== null) {
                $this->write($to, $code, $value);
            }
        }
    }

    /**
     * Put a value where both the model and the API see it.
     *
     * @param object $address
     * @param string $code
     * @param string $value
     * @return void
     */
    public function write(object $address, string $code, string $value): void
    {
        if ($address instanceof DataObject) {
            $address->setData($code, $value);
        }

        if (method_exists($address, 'setCustomAttribute')) {
            $address->setCustomAttribute($code, $value);
        }
    }

    /**
     * One string for what a form sent: an uploaded file is its stored path, several choices a list.
     *
     * @param mixed $value
     * @return string
     */
    public function flatten($value): string
    {
        if (!is_array($value)) {
            return (string) $value;
        }

        if (isset($value[0])) {
            if (is_array($value[0])) {
                return (string) ($value[0]['file'] ?? $value[0]['value'] ?? '');
            }
        }

        if (isset($value['file'])) {
            return (string) ($value['file'] ?? $value['value']);
        }

        if (isset($value['value'])) {
            return (string) ($value['file'] ?? $value['value']);
        }

        return implode(',', array_filter($value, 'is_scalar'));
    }
}
