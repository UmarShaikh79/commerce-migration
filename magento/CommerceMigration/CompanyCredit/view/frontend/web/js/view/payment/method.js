/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define([
    'Magento_Checkout/js/view/payment/default',
    'Magento_Checkout/js/model/quote',
    'Magento_Catalog/js/price-utils',
    'mage/translate'
], function (Component, quote, priceUtils, $t) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'CommerceMigration_CompanyCredit/payment/method',
            poNumber: ''
        },

        initObservable: function () {
            this._super().observe(['poNumber']);

            return this;
        },

        credit: function () {
            return window.checkoutConfig.payment.companycredit || null;
        },

        charge: function () {
            var totals = quote.getTotals()();

            return this.credit() && totals ? totals['base_grand_total'] * this.credit().rate : 0;
        },

        hasNoRate: function () {
            return Boolean(this.credit()) && !this.credit().rate;
        },

        isOverLimit: function () {
            return Boolean(this.credit()) && this.charge() > this.credit().available + 0.00001;
        },

        isBlocked: function () {
            return this.hasNoRate() || this.isOverLimit() && !this.credit().exceedLimit;
        },

        money: function (amount) {
            var format = Object.assign({}, quote.getPriceFormat());

            format.pattern = this.credit().symbol ? this.credit().symbol + '%s' : this.credit().currency + ' %s';

            return priceUtils.formatPrice(amount, format);
        },

        exceededMessage: function () {
            return $t('The credit limit for %1 is %2. It will be exceeded by %3 with this order.')
                .replace('%1', this.credit().companyName)
                .replace('%2', this.credit().limitFormatted)
                .replace('%3', this.money(this.charge() - this.credit().available));
        },

        getData: function () {
            return {
                method: this.item.method,
                'po_number': this.poNumber(),
                'additional_data': null
            };
        }
    });
});
