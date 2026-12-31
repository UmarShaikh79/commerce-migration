/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define([
    'Magento_PageBuilder/js/mass-converter/widget-directive-abstract',
    'Magento_PageBuilder/js/utils/object'
], function (Abstract, objectUtils) {
    'use strict';

    var Parent = Abstract.default || Abstract;

    function Converter() {}

    Converter.prototype = Object.create(Parent.prototype);
    Converter.prototype.constructor = Converter;

    // The stored directive is read into the fields of the settings form.
    Converter.prototype.fromDom = function (data, config) {
        var attributes = Parent.prototype.fromDom.call(this, data, config);

        data.template = attributes.template;
        data.block_id = attributes.banner_ids;

        return data;
    };

    // And written back in the form Commerce stores.
    Converter.prototype.toDom = function (data, config) {
        if (!data.block_id || !data.template) {
            return data;
        }

        objectUtils.set(data, config.html_variable, this.buildDirective({
            type: 'Magento\\Banner\\Block\\Widget\\Banner',
            'display_mode': 'fixed',
            rotate: '',
            template: data.template,
            'banner_ids': data.block_id,
            'unique_id': data.block_id,
            'type_name': 'Dynamic Blocks Rotator'
        }));

        return data;
    };

    return Converter;
});
