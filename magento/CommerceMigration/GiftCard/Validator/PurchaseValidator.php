<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Validator;

use CommerceMigration\GiftCard\Data\Purchase;
use CommerceMigration\GiftCard\Exception\PurchaseException;
use CommerceMigration\GiftCard\Model\ProductSettings;
use Magento\Catalog\Model\Product;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Validator\EmailAddress;

/**
 * Checks what a buyer filled in and works out the amount of the card in the base currency.
 */
class PurchaseValidator
{
    /** @var ProductSettings */
    private ProductSettings $settings;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $currency;

    /** @var EmailAddress */
    private EmailAddress $email;

    /**
     * Constructor.
     *
     * @param ProductSettings $settings
     * @param PriceCurrencyInterface $currency
     * @param EmailAddress $email
     */
    public function __construct(ProductSettings $settings, PriceCurrencyInterface $currency, EmailAddress $email)
    {
        $this->settings = $settings;
        $this->currency = $currency;
        $this->email = $email;
    }

    /**
     * Validate the purchase validator.
     *
     * @param Product $product
     * @param Purchase $purchase
     * @return float
     * @throws PurchaseException
     */
    public function validate(Product $product, Purchase $purchase): float
    {
        $amount = $this->amount($product, $purchase);
        $this->required($purchase, 'giftcard_sender_name', __('Enter the sender name.'));
        $this->required($purchase, 'giftcard_recipient_name', __('Enter the recipient name.'));
        if ($this->settings->isSentByEmail($product)) {
            $this->address($purchase, 'giftcard_sender_email', __('Enter a valid sender email.'));
            $this->address($purchase, 'giftcard_recipient_email', __('Enter a valid recipient email.'));
        }

        $limit = $this->settings->messageMaxLength();
        if (mb_strlen($purchase->text('giftcard_message')) > $limit) {
            throw new PurchaseException(__('The message is longer than %1 characters.', $limit));
        }

        return $amount;
    }

    /**
     * A listed amount is already in the base currency; a typed one is in the currency shown to the buyer.
     *
     * @param Product $product
     * @param Purchase $purchase
     * @return float
     * @throws PurchaseException
     */
    private function amount(Product $product, Purchase $purchase): float
    {
        $listed = $purchase->text('giftcard_amount');
        $amounts = $this->settings->amounts($product);
        if ($listed !== '') {
            if ($listed !== 'custom') {
                return $this->listed((float) $listed, $amounts);
            }
        }

        $typed = $purchase->text('custom_giftcard_amount');
        if ($this->isOnlyChoice($product, $typed, $amounts)) {
            return $amounts[0];
        }

        if (!$this->settings->isOpenAmount($product)) {
            throw new PurchaseException(__('Choose an amount for the gift card.'));
        }

        if (!is_numeric($typed)) {
            throw new PurchaseException(__('Choose an amount for the gift card.'));
        }

        $rate = (float) $this->currency->convert(1, $product->getStore());
        $amount = round((float) $typed / ($rate > 0 ? $rate : 1), 2);
        $maximum = $this->settings->openMaximum($product);
        if ($amount <= 0) {
            throw new PurchaseException(__('The amount is outside what this gift card allows.'));
        }

        if ($amount < $this->settings->openMinimum($product)) {
            throw new PurchaseException(__('The amount is outside what this gift card allows.'));
        }

        if ($maximum <= 0) {
            return $amount;
        }

        if ($amount <= $maximum) {
            return $amount;
        }

        throw new PurchaseException(__('The amount is outside what this gift card allows.'));
    }

    /**
     * Listed the purchase validator.
     *
     * @param float $chosen
     * @param float[] $amounts
     * @return float
     * @throws PurchaseException
     */
    private function listed(float $chosen, array $amounts): float
    {
        foreach ($amounts as $amount) {
            if (abs($amount - $chosen) < 0.001) {
                return $amount;
            }
        }

        throw new PurchaseException(__('Choose an amount for the gift card.'));
    }

    /**
     * Required the purchase validator.
     *
     * @param Purchase $purchase
     * @param string $key
     * @param \Magento\Framework\Phrase $message
     * @return void
     * @throws PurchaseException
     */
    private function required(Purchase $purchase, string $key, $message): void
    {
        if ($purchase->text($key) === '') {
            throw new PurchaseException($message);
        }
    }

    /**
     * Address the purchase validator.
     *
     * @param Purchase $purchase
     * @param string $key
     * @param \Magento\Framework\Phrase $message
     * @return void
     * @throws PurchaseException
     */
    private function address(Purchase $purchase, string $key, $message): void
    {
        if (!$this->email->isValid($purchase->text($key))) {
            throw new PurchaseException($message);
        }
    }

    /**
     * With one fixed amount and nothing typed, that amount is meant.
     *
     * @param Product $product
     * @param string $typed
     * @param array $amounts
     * @return bool
     */
    private function isOnlyChoice(Product $product, string $typed, array $amounts): bool
    {
        if ($typed !== '') {
            return false;
        }

        if (count($amounts) !== 1) {
            return false;
        }

        return !$this->settings->isOpenAmount($product);
    }
}
