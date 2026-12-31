<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

use CommerceMigration\PurchaseOrder\Data\Cart;
use Magento\Directory\Model\CurrencyFactory;

/**
 * Whether a cart meets the conditions of an approval rule.
 */
class ConditionMatcher
{
    /** @var CurrencyFactory */
    private CurrencyFactory $currencies;

    /**
     * Constructor.
     *
     * @param CurrencyFactory $currencies
     */
    public function __construct(
        CurrencyFactory $currencies
    ) {
        $this->currencies = $currencies;
    }

    /**
     * A condition that cannot be read counts as met, so that approval is asked rather than skipped.
     *
     * @param array<string,mixed> $condition
     * @param Cart $cart
     * @return bool
     */
    public function matches(array $condition, Cart $cart): bool
    {
        if (isset($condition['conditions'])) {
            return $this->combine($condition, $cart);
        }

        $attribute = (string) ($condition['attribute'] ?? '');
        $actual = $this->actual($attribute, $cart);
        if ($actual === null) {
            return true;
        }

        if ($attribute !== 'number_of_skus') {
            $actual = $this->converted($actual, $cart->getCurrency(), (string) ($condition['currency_code'] ?? ''));
        }

        return $actual === null ? true : $this->compare($actual, $condition);
    }

    /**
     * Compare the condition matcher.
     *
     * @param float $actual
     * @param array<string,mixed> $condition
     * @return bool
     */
    private function compare(float $actual, array $condition): bool
    {
        $expected = (float) ($condition['value'] ?? 0);
        switch ((string) ($condition['operator'] ?? '')) {
            case '>':
                return $actual > $expected;
            case '>=':
                return $actual >= $expected;
            case '<':
                return $actual < $expected;
            case '<=':
                return $actual <= $expected;
            default:
                return true;
        }
    }

    /**
     * The amount in the currency of the rule; null when there is no rate.
     *
     * @param float $amount
     * @param string $from
     * @param string $to
     * @return float|null
     */
    private function converted(float $amount, string $from, string $to): ?float
    {
        if ($to === '') {
            return $amount;
        }

        if ($from === '') {
            return $amount;
        }

        if ($from === $to) {
            return $amount;
        }

        $rate = (float) $this->currencies->create()->load($from)->getAnyRate($to);

        return $rate > 0 ? round($amount * $rate, 2) : null;
    }

    /**
     * Combine the condition matcher.
     *
     * @param array<string,mixed> $condition
     * @param Cart $cart
     * @return bool
     */
    private function combine(array $condition, Cart $cart): bool
    {
        $parts = (array) $condition['conditions'];
        if ($parts === []) {
            return true;
        }

        $held = array_filter($parts, fn (array $part) => $this->matches($part, $cart));
        if (($condition['aggregator'] ?? 'all') === 'any') {
            return $held !== [];
        }

        return count($held) === count($parts);
    }

    /**
     * Actual the condition matcher.
     *
     * @param string $attribute
     * @param Cart $cart
     * @return float|null
     */
    private function actual(string $attribute, Cart $cart): ?float
    {
        $figures = [
            'grand_total' => $cart->getGrandTotal(),
            'number_of_skus' => (float) $cart->getSkuCount(),
            'shipping_incl_tax' => $cart->getShipping(),
            'shipping_amount' => $cart->getShipping(),
        ];

        return $figures[$attribute] ?? null;
    }
}
