/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

define(['jquery', 'mage/cookies'], function ($) {
    'use strict';

    return function (config, element) {
        $(element).find('button').on('click', function () {
            var form = $(config.form);

            // the product form itself is sent, so that a chosen file goes with it
            $.each(config.fields, function (name, value) {
                $('<input type="hidden">').attr('name', name).val(value).appendTo(form);
            });
            form.find('[name="form_key"]').val($.mage.cookies.get('form_key'));
            form.attr('action', config.url);
            form[0].submit();
        });
    };
});
