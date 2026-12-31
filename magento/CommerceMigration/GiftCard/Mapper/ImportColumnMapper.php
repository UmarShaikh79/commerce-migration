<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Mapper;

/**
 * Turns the gift card columns of a product import file into product attribute values.
 */
class ImportColumnMapper
{
    private const PREFIX = 'giftcard_';

    private const PLAIN = ['allow_open_amount', 'open_amount_min', 'open_amount_max'];

    private const FOLLOWS_CONFIG = ['is_redeemable', 'lifetime', 'allow_message', 'email_template'];

    /**
     * A column that is absent leaves the value alone; an absent setting column means "use the store setting".
     *
     * @param array<string,mixed> $row
     * @return array<string, mixed>
     */
    public function attributes(array $row): array
    {
        $values = [];
        foreach (self::PLAIN as $code) {
            if ($this->isFilled($row, self::PREFIX . $code)) {
                $values[$code] = $row[self::PREFIX . $code];
            }
        }

        foreach (self::FOLLOWS_CONFIG as $code) {
            $filled = $this->isFilled($row, self::PREFIX . $code);
            $values['use_config_' . $code] = $filled ? 0 : 1;
            if ($filled) {
                $values[$code] = $row[self::PREFIX . $code];
            }
        }

        if (strtolower((string) ($row['giftcard_type'] ?? '')) === 'virtual') {
            $values['weight'] = null;
        }

        return $values;
    }

    /**
     * Amounts the import column mapper.
     *
     * @param array<string,mixed> $row
     * @param string $separator
     * @return float[]|null Null when the file says nothing about amounts.
     */
    public function amounts(array $row, string $separator): ?array
    {
        if (!$this->isFilled($row, 'giftcard_amount')) {
            return null;
        }

        $amounts = [];
        foreach (explode($separator, (string) $row['giftcard_amount']) as $amount) {
            if (is_numeric(trim($amount))) {
                $amounts[] = (float) trim($amount);
            }
        }

        return $amounts;
    }

    /**
     * A new card needs at least one fixed amount or an open one.
     *
     * @param array<string,mixed> $row
     * @return bool
     */
    public function hasPrice(array $row): bool
    {
        return !empty($row['giftcard_amount']) || !empty($row[self::PREFIX . 'allow_open_amount']);
    }

    /**
     * Tells whether it is filled.
     *
     * @param array<string,mixed> $row
     * @param string $column
     * @return bool
     */
    private function isFilled(array $row, string $column): bool
    {
        return isset($row[$column]) && $row[$column] !== '';
    }
}
