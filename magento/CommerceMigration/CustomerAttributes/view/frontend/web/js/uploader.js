/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define(['Magento_Ui/js/form/element/file-uploader'], function (Uploader) {
    'use strict';

    // The address upload address expects the file under custom_attributes[code].
    return Uploader.extend({
        initialize: function () {
            this._super();
            this.inputName = this.paramName;

            return this;
        }
    });
});
