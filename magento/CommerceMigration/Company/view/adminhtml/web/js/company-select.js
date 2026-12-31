/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define([
    'Magento_Ui/js/form/element/ui-select'
], function (Select) {
    'use strict';

    /**
     * A searchable list that asks the server, so it stays quick with many companies.
     */
    return Select.extend({
        defaults: {
            multiple: false,
            filterOptions: true,
            searchOptions: true,
            disableLabel: true,
            chipsEnabled: false,
            levelsVisibility: '1',
            elementTmpl: 'ui/grid/filters/elements/ui-select',
            options: [],
            imports: {
                selected: '${ $.provider }:data.commerce_company.options'
            },
            listens: {
                selected: 'useSelected'
            }
        },

        /**
         * The current company's name, so it shows before any search.
         *
         * @param {Array} selected
         */
        useSelected: function (selected) {
            if (!selected || !selected.length) {
                return;
            }

            this.cacheOptions.plain = selected;
            this.options(selected);
            this.value(selected[0].value);
        }
    });
});
