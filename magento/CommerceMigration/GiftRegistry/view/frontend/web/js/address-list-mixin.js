/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

/**
 * Adds the registry addresses to the list before checkout reads it, so the tile also shows to a buyer
 * who has no saved address.
 */
define(['Magento_Checkout/js/model/address-converter'], function (addressConverter) {
    'use strict';

    return function (addressList) {
        var config = window.checkoutConfig || {};

        (config.commerceRegistryAddresses || []).forEach(function (address) {
            addressList.push(addressConverter.formAddressDataToQuoteAddress(address));
        });

        return addressList;
    };
});
