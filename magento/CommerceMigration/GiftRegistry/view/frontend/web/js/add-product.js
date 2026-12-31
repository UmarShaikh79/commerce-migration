/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

/**
 * Sends the product form, with the chosen options, to a gift registry instead of the cart.
 */
define(['jquery'], function ($) {
    'use strict';

    return function (config, button) {
        $(button).on('click', function () {
            var form = $('#product_addtocart_form'),
                chosen = $('<input type="hidden" name="entity">').val($('#commerce-registry-product').val());

            form.append(chosen);
            form.attr('action', config.url);
            form[0].submit();
        });
    };
});
