/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define(['jquery'], function ($) {
    'use strict';

    // A form template without a place for extra fields: move them inside it.
    return function (config, element) {
        var target = $(config.target).first();

        // A page without that part of the form has nowhere to put the fields.
        if (target.length) {
            target.append(element);
        } else {
            $(element).remove();
        }
    };
});
