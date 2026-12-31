/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define([
    'jquery',
    'uiComponent',
    'mage/url',
    'mage/storage',
    'Magento_Checkout/js/model/full-screen-loader',
    'Magento_Checkout/js/action/get-payment-information',
    'Magento_Ui/js/model/messageList'
], function ($, Component, urlBuilder, storage, loader, getPaymentInformation, messages) {
    'use strict';

    var config = window.checkoutConfig.storeCredit || {};

    return Component.extend({
        defaults: {
            template: 'CommerceMigration_StoreCredit/payment',
            available: config.available,
            used: config.used
        },

        initObservable: function () {
            this._super().observe(['used']);

            return this;
        },

        toggle: function () {
            var use = !this.used();

            loader.startLoader();
            $.ajax({
                url: urlBuilder.build('storecredit/cart/apply'),
                type: 'post',
                dataType: 'json',
                data: {use: use ? 1 : 0, 'form_key': $.mage.cookies.get('form_key')}
            }).done(function (response) {
                if (!response.success) {
                    messages.addErrorMessage({message: response.message});

                    return;
                }

                this.used(use);
                getPaymentInformation($.Deferred());
            }.bind(this)).always(function () {
                loader.stopLoader();
            });
        }
    });
});
