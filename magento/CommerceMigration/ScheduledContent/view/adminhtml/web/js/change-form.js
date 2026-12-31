/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

/**
 * The fields offered depend on the kind, and the value input on the field.
 */
define([], function () {
    'use strict';

    function option(value, label) {
        var element = document.createElement('option');

        element.value = value;
        element.textContent = label;

        return element;
    }

    function input(field) {
        var element;

        if (field && field.input === 'select') {
            element = document.createElement('select');
            element.className = 'admin__control-select';
            field.options.forEach(function (item) {
                element.appendChild(option(item.value, item.label));
            });
        } else if (field && field.input === 'textarea') {
            element = document.createElement('textarea');
            element.className = 'admin__control-textarea';
            element.rows = 6;
            element.cols = 80;
        } else {
            element = document.createElement('input');
            element.className = 'admin__control-text';
            element.type = field && (field.input === 'date' || field.input === 'number') ? field.input : 'text';
            element.step = 'any';
        }
        element.name = 'value';

        return element;
    }

    return function (config, form) {
        var types = JSON.parse(form.dataset.types),
            type = form.querySelector('[name="type"]'),
            field = form.querySelector('[name="field"]');

        function showValue() {
            var chosen = types[type.value].fields.find(function (item) {
                return item.code === field.value;
            });

            form.querySelector('[data-value]').replaceChildren(input(chosen));
        }

        function showFields() {
            var chosen = types[type.value];

            form.querySelector('[data-reference-hint]').textContent = chosen.hint + ' ';
            form.querySelector('[data-store]').hidden = !chosen.perStore;
            field.replaceChildren.apply(field, chosen.fields.map(function (item) {
                return option(item.code, item.label);
            }));
            showValue();
        }

        type.addEventListener('change', showFields);
        field.addEventListener('change', showValue);
        showFields();
    };
});
