/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

/**
 * One wrapping row of the cart and checkout totals.
 */
define([
    'Magento_Checkout/js/view/summary/abstract-total',
    'Magento_Checkout/js/model/totals'
], function (Total, totals) {
    'use strict';

    return Total.extend({
        defaults: {
            template: 'CommerceMigration_GiftWrapping/total'
        },

        segment_: function () {
            return totals.getSegment(this.segment);
        },

        isShown: function () {
            return !!this.segment_();
        },

        getTitle: function () {
            return this.segment_().title;
        },

        getValue: function () {
            return this.getFormattedPrice(this.segment_().value);
        }
    });
});
