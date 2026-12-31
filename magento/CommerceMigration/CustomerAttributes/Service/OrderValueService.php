<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Service;

use CommerceMigration\CustomerAttributes\Model\ResourceModel\SalesValue;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address as QuoteAddress;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address as OrderAddress;

/**
 * Keeps the values of quotes and orders in their own tables, and puts them back when those are read.
 */
class OrderValueService
{
    /** @var SalesValue */
    private SalesValue $values;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var AddressRepositoryInterface */
    private AddressRepositoryInterface $addresses;

    /** @var AddressValues */
    private AddressValues $addressValues;

    /**
     * Constructor.
     *
     * @param SalesValue $values
     * @param CustomerRepositoryInterface $customers
     * @param AddressRepositoryInterface $addresses
     * @param AddressValues $addressValues
     */
    public function __construct(
        SalesValue $values,
        CustomerRepositoryInterface $customers,
        AddressRepositoryInterface $addresses,
        AddressValues $addressValues
    ) {
        $this->values = $values;
        $this->customers = $customers;
        $this->addresses = $addresses;
        $this->addressValues = $addressValues;
    }

    /**
     * Keep the customer values of a quote.
     *
     * @param Quote $quote
     * @return void
     */
    public function saveQuote(Quote $quote): void
    {
        $this->writeCustomer('quote', (int) $quote->getId(), $quote, (int) $quote->getCustomerId());
    }

    /**
     * Keep the values of a quote address.
     *
     * @param QuoteAddress $address
     * @return void
     */
    public function saveQuoteAddress(QuoteAddress $address): void
    {
        $this->writeAddress('quote_address', (int) $address->getId(), $address);
    }

    /**
     * Keep the values of a new order and of its addresses.
     *
     * @param Order $order
     * @param Quote|null $quote
     * @return void
     */
    public function copy(Order $order, ?Quote $quote = null): void
    {
        $source = $quote ?? $order;
        $this->writeCustomer('order', (int) $order->getEntityId(), $source, (int) $order->getCustomerId());
        foreach ($order->getAddresses() ?? [] as $address) {
            $this->writeAddress('order_address', (int) $address->getEntityId(), $address);
        }
    }

    /**
     * Put the stored values on a quote or an order, under their column names.
     *
     * @param string $type quote or order.
     * @param Quote|Order $record
     * @return void
     */
    public function load(string $type, $record): void
    {
        if (!$record->getId()) {
            return;
        }

        foreach ($this->values->load($type, (int) $record->getId()) as $column => $value) {
            $record->setData($column, $value);
        }
    }

    /**
     * Put the stored values on a quote or order address.
     *
     * @param string $type quote_address or order_address.
     * @param QuoteAddress|OrderAddress $address
     * @return void
     */
    public function loadAddress(string $type, $address): void
    {
        if (!$address->getId()) {
            return;
        }

        foreach ($this->values->load($type, (int) $address->getId()) as $code => $value) {
            $this->addressValues->write($address, $code, (string) $value);
        }
    }

    /**
     * Write the customer columns: what the record holds, else what the customer has.
     *
     * @param string $type
     * @param int $entityId
     * @param Quote|Order $record
     * @param int $customerId
     * @return void
     */
    private function writeCustomer(string $type, int $entityId, $record, int $customerId): void
    {
        $columns = $this->values->columns($type);
        if (!$entityId) {
            return;
        }

        if (!$columns) {
            return;
        }

        $customer = null;
        $values = [];
        foreach ($columns as $column) {
            $value = $record->getData($column);
            if ($value === null) {
                if ($customerId) {
                    $customer = $customer ?? $this->customers->getById($customerId);
                    $attribute = $customer->getCustomAttribute(substr($column, strlen('customer_')));
                    $value = $attribute ? $attribute->getValue() : null;
                }
            }

            if ($value === null) {
                continue;
            }

            if ($value === '') {
                continue;
            }

            $values[$column] = $this->addressValues->flatten($value);
        }

        $this->values->save($type, $entityId, $values);
    }

    /**
     * Write the address columns: what the address holds, else what the saved address has.
     *
     * @param string $type
     * @param int $entityId
     * @param QuoteAddress|OrderAddress $address
     * @return void
     */
    private function writeAddress(string $type, int $entityId, $address): void
    {
        $columns = $this->values->columns($type);
        if (!$entityId) {
            return;
        }

        if (!$columns) {
            return;
        }

        $saved = $this->savedAddress((int) $address->getCustomerAddressId());
        $values = [];
        foreach ($columns as $column) {
            $value = $this->addressValues->read($address, $column);
            if ($value === null) {
                if ($saved) {
                    $value = $this->addressValues->read($saved, $column);
                }
            }

            if ($value === null) {
                continue;
            }

            if ($value === '') {
                continue;
            }

            $values[$column] = $value;
        }

        $this->values->save($type, $entityId, $values);
    }

    /**
     * The customer address a quote or order address was taken from.
     *
     * @param int $addressId
     * @return object|null
     */
    private function savedAddress(int $addressId): ?object
    {
        if (!$addressId) {
            return null;
        }

        try {
            return $this->addresses->getById($addressId);
        } catch (NoSuchEntityException $exception) {
            return null;
        }
    }
}
