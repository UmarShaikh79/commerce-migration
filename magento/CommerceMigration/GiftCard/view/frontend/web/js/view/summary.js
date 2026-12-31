/**
 * @package CommerceMigration_GiftCard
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
            template: 'CommerceMigration_GiftCard/summary'
        },

        /** The gift card line of the totals, when there is one. */
        getSegment: function () {
            return totals.getSegment('giftcardaccount');
        },

        /** @returns {Boolean} */
        isDisplayed: function () {
            var segment = this.getSegment();

            return !!segment && segment.value !== 0;
        },

        /** @returns {String} */
        getTitle: function () {
            return this.getSegment().title;
        },

        /** @returns {String} */
        getValue: function () {
            return this.getFormattedPrice(this.getSegment().value);
        }
    });
});
