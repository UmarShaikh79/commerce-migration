<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Plugin;

use CommerceMigration\CustomerAttributes\Service\AddressValues;
use Magento\Customer\Api\Data\AddressInterface as CustomerAddress;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\ToOrderAddress;
use Magento\Sales\Api\Data\OrderAddressInterface;

/**
 * Keeps the custom values when an address moves between the address book, the quote and the order.
 */
class CarryAddressValues
{
    /** @var AddressValues */
    private AddressValues $values;

    /**
     * Constructor.
     *
     * @param AddressValues $values
     */
    public function __construct(AddressValues $values)
    {
        $this->values = $values;
    }

    /**
     * Quote address to order address.
     *
     * @param ToOrderAddress $converter
     * @param OrderAddressInterface $result
     * @param Address $address
     * @return OrderAddressInterface
     */
    public function afterConvert(ToOrderAddress $converter, OrderAddressInterface $result, Address $address)
    {
        $this->values->copy($address, $result);

        return $result;
    }

    /**
     * Quote address to address book.
     *
     * @param Address $address
     * @param CustomerAddress $result
     * @return CustomerAddress
     */
    public function afterExportCustomerAddress(Address $address, CustomerAddress $result)
    {
        $this->values->copy($address, $result);

        return $result;
    }

    /**
     * Address book to quote address.
     *
     * @param Address $address
     * @param Address $result
     * @param CustomerAddress $from
     * @return Address
     */
    public function afterImportCustomerAddressData(Address $address, $result, CustomerAddress $from)
    {
        $this->values->copy($from, $address);

        return $result;
    }
}
