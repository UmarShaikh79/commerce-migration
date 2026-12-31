<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Plugin;

use CommerceMigration\CustomerAttributes\Service\AddressValues;
use CommerceMigration\CustomerAttributes\Service\AttributeCodes;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Api\GuestPaymentInformationManagementInterface;
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use Magento\Quote\Api\Data\AddressInterface;

/**
 * Checkout sends several choices as a list and a file as a record: both are stored as one string.
 */
class CheckoutAddressValues
{
    /** @var AttributeCodes */
    private AttributeCodes $codes;

    /** @var AddressValues */
    private AddressValues $values;

    /**
     * Constructor.
     *
     * @param AttributeCodes $codes
     * @param AddressValues $values
     */
    public function __construct(AttributeCodes $codes, AddressValues $values)
    {
        $this->codes = $codes;
        $this->values = $values;
    }

    /**
     * Shipping step.
     *
     * @param ShippingInformationManagementInterface $subject
     * @param mixed $cartId
     * @param ShippingInformationInterface $information
     * @return void
     */
    public function beforeSaveAddressInformation(
        ShippingInformationManagementInterface $subject,
        $cartId,
        ShippingInformationInterface $information
    ): void {
        $this->flatten($information->getShippingAddress());
        $this->flatten($information->getBillingAddress());
    }

    /**
     * Payment step.
     *
     * @param object $subject
     * @param mixed $cartId
     * @param mixed $emailOrPayment
     * @param mixed $paymentOrBilling
     * @param mixed $billing
     * @return void
     */
    public function beforeSavePaymentInformation(
        $subject,
        $cartId,
        $emailOrPayment,
        $paymentOrBilling = null,
        $billing = null
    ): void {
        // The guest form of this method has the email before the payment.
        $this->flatten($subject instanceof GuestPaymentInformationManagementInterface ? $billing : $paymentOrBilling);
    }

    /**
     * Placing the order from the payment step takes the same arguments.
     *
     * @param object $subject
     * @param mixed $cartId
     * @param mixed $emailOrPayment
     * @param mixed $paymentOrBilling
     * @param mixed $billing
     * @return void
     */
    public function beforeSavePaymentInformationAndPlaceOrder(
        $subject,
        $cartId,
        $emailOrPayment,
        $paymentOrBilling = null,
        $billing = null
    ): void {
        $this->beforeSavePaymentInformation($subject, $cartId, $emailOrPayment, $paymentOrBilling, $billing);
    }

    /**
     * Turn each custom value of an address into a string.
     *
     * @param AddressInterface|null $address
     * @return void
     */
    private function flatten($address): void
    {
        if (!$address instanceof AddressInterface) {
            return;
        }

        foreach ($this->codes->address() as $code) {
            $attribute = $address->getCustomAttribute($code);
            if ($attribute !== null) {
                $attribute->setValue($this->values->flatten($attribute->getValue()));
            }
        }
    }
}
