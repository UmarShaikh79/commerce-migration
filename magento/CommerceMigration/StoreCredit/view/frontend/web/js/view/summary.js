/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define([
    'Magento_Checkout/js/view/summary/abstract-total',
    'Magento_Checkout/js/model/totals'
], function (Component, totals) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'CommerceMigration_StoreCredit/summary'
        },

        getSegment: function () {
            return totals.getSegment('customerbalance');
        },

        isDisplayed: function () {
            var segment = this.getSegment();

            return !!segment && segment.value !== 0;
        },

        getTitle: function () {
            return this.getSegment().title;
        },

        getValue: function () {
            return this.getFormattedPrice(this.getSegment().value);
        }
    });
});
