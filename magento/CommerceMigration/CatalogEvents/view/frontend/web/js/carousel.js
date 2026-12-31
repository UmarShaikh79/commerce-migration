/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

/**
 * Shows a frame of events and moves it by the scroll step.
 */
define([], function () {
    'use strict';

    return function (config, element) {
        var items = element.querySelectorAll('li'),
            first = 0;

        function show() {
            items.forEach(function (item, index) {
                item.hidden = index < first || index >= first + config.pageSize;
            });
            element.querySelector('.backward').disabled = first === 0;
            element.querySelector('.forward').disabled = first + config.pageSize >= items.length;
        }

        element.querySelectorAll('[data-step]').forEach(function (button) {
            button.addEventListener('click', function () {
                var last = Math.max(0, items.length - config.pageSize);

                first = Math.min(last, Math.max(0, first + Number(button.dataset.step) * config.scrollSize));
                show();
            });
        });
        show();
    };
});
