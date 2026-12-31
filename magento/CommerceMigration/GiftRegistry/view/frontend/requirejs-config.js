/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

var config = {
    config: {
        mixins: {
            'Magento_Customer/js/model/address-list': {
                'CommerceMigration_GiftRegistry/js/address-list-mixin': true
            }
        }
    }
};
