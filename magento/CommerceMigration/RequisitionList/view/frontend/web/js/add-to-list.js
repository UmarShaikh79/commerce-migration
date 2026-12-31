/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

define(['jquery', 'mage/cookies'], function ($) {
    'use strict';

    return function (config, element) {
        var box = $(element),
            select = box.find('[data-role="list"]'),
            name = box.find('[data-role="name"]');

        $.getJSON(config.listsUrl).done(function (response) {
            if (!response.enabled) {
                return;
            }

            $.each(response.lists, function (index, list) {
                $('<option>').val(list.id).text(list.name).appendTo(select);
            });
            $('<option>').val(0).text(box.find('[data-role="new-label"]').text()).appendTo(select);
            select.trigger('change');
            box.show();
        });

        select.on('change', function () {
            name.toggle(select.val() === '0');
        });

        box.find('[data-role="add"]').on('click', function () {
            var fields = config.form ? $(config.form).serializeArray() : [],
                form = $('<form method="post">').attr('action', config.url).hide();

            fields = fields.filter(function (field) {
                return field.name !== 'form_key';
            });
            fields.push(
                {name: 'form_key', value: $.mage.cookies.get('form_key')},
                {name: 'requisition_id', value: select.val()},
                {name: 'new_name', value: name.val()}
            );
            $.each(fields, function (index, field) {
                $('<input type="hidden">').attr('name', field.name).val(field.value).appendTo(form);
            });
            form.appendTo(document.body).trigger('submit');
        });
    };
});
