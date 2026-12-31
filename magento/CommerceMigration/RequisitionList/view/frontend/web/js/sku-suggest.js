/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

define(['jquery'], function ($) {
    'use strict';

    return function (config, element) {
        var box = $(element),
            sku = box.find('[data-role="sku"]'),
            qty = box.find('[data-role="qty"]'),
            found = box.find('[data-role="found"]'),
            timer;

        sku.on('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                $.getJSON(config.url, {q: sku.val()}).done(function (products) {
                    found.empty();
                    $.each(products, function (index, product) {
                        $('<option>').val(product.sku).text(product.name).appendTo(found);
                    });
                });
            }, 250);
        });

        box.find('[data-role="add"]').on('click', function () {
            var lines = $('#quickorder-lines'),
                value = $.trim(sku.val());

            if (!value) {
                return;
            }

            lines.val($.trim(lines.val() + '\n' + value + ',' + (qty.val() || 1)));
            sku.val('').trigger('focus');
            qty.val(1);
        });
    };
});
