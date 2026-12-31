/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define([
    'jquery',
    'ko',
    'uiComponent',
    'mage/url',
    'Magento_Checkout/js/action/get-payment-information',
    'Magento_Checkout/js/action/recollect-shipping-rates'
], function ($, ko, Component, url, getPaymentInformation, recollectShippingRates) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'CommerceMigration_GiftCard/payment'
        },

        initialize: function () {
            this._super();
            this.code = ko.observable('');
            this.message = ko.observable('');
            this.busy = ko.observable(false);

            return this;
        },

        /** Sends the code, then reads totals and payment methods again. */
        apply: function (form) {
            var self = this,
                token = $(form).find('[name="g-recaptcha-response"]').val();

            this.busy(true);
            $.post(url.build('giftcard/cart/add'), {
                'giftcard_code': this.code(),
                'g-recaptcha-response': token || '',
                'form_key': $.mage.cookies.get('form_key')
            }).done(function (response) {
                // A refused reCAPTCHA answers with a redirect instead of the usual reply.
                self.message(response.message || $.mage.__('Complete the reCAPTCHA and try again.'));

                if (response.success) {
                    self.code('');
                    recollectShippingRates();
                    getPaymentInformation();
                }
            }).always(function () {
                self.busy(false);
            });
        }
    });
});
