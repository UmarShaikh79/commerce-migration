/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

/**
 * Days, hours, minutes and seconds left.
 */
define(['mage/translate'], function ($t) {
    'use strict';

    return function (config, element) {
        var timer;

        function two(number) {
            return String(number).padStart(2, '0');
        }

        function show() {
            var left = Math.max(0, Math.floor(config.end - Date.now() / 1000));

            element.textContent = Math.floor(left / 86400) + ' ' + $t('days') + ' ' +
                two(Math.floor(left % 86400 / 3600)) + ':' + two(Math.floor(left % 3600 / 60)) + ':' +
                two(left % 60);
            if (left === 0) {
                clearInterval(timer);
            }
        }

        timer = setInterval(show, 1000);
        show();
    };
});
