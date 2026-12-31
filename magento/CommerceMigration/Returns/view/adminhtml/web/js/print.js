/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define([], function () {
    'use strict';

    return function (config, button) {
        button.addEventListener('click', function () {
            window.print();
        });
    };
});
