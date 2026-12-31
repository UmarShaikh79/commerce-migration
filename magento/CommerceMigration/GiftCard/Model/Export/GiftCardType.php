<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Export;

use Magento\CatalogImportExport\Model\Export\Product\Type\AbstractType;

/**
 * Lets the product export include gift card products.
 */
class GiftCardType extends AbstractType
{
}
