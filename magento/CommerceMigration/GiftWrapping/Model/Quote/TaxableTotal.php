<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Model\Quote;

use CommerceMigration\GiftWrapping\Model\Config;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Total as AddressTotal;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;
use Magento\Tax\Model\Sales\Total\Quote\CommonTaxCollector as Tax;

/**
 * Hands wrapping and card to the tax calculation, just before it runs.
 */
class TaxableTotal extends AbstractTotal
{
    public const ITEM = 'item_gw';

    public const ORDER = 'quote_gw';

    public const CARD = 'printed_card_gw';

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
        $this->setCode('commerce_giftwrapping_taxable');
    }

    /**
     * @inheritDoc
     */
    public function collect(Quote $quote, ShippingAssignmentInterface $shippingAssignment, AddressTotal $total)
    {
        $address = $shippingAssignment->getShipping()->getAddress();
        if ($address->getAddressType() !== Address::TYPE_SHIPPING) {
            return $this;
        }

        $taxClassId = $this->config->taxClassId((int) $quote->getStoreId());
        $count = 0;
        foreach ($shippingAssignment->getItems() as $item) {
            $taxables = [];
            if (!$item->getParentItem()) {
                if ((float) $item->getData('gw_base_price') > 0) {
                    $taxables[] = $this->taxable(
                        self::ITEM,
                        self::ITEM . (++$count),
                        [(float) $item->getData('gw_price'), (float) $item->getData('gw_base_price')],
                        (float) $item->getQty(),
                        $taxClassId
                    );
                }
            }

            $item->setAssociatedTaxables($taxables);
        }

        $own = [self::ORDER => 'gw', self::CARD => 'gw_card'];
        $taxables = array_values(array_filter(
            (array) $address->getAssociatedTaxables(),
            static function (array $taxable) use ($own): bool {
                return !isset($own[$taxable[Tax::KEY_ASSOCIATED_TAXABLE_TYPE]]);
            }
        ));
        foreach ($own as $type => $prefix) {
            $base = (float) $total->getData($prefix . '_base_price');
            if ($base <= 0) {
                continue;
            }

            $amounts = [(float) $total->getData($prefix . '_price'), $base];
            $taxable = $this->taxable($type, $type, $amounts, 1.0, $taxClassId);
            $taxable[Tax::KEY_ASSOCIATED_TAXABLE_ASSOCIATION_ITEM_CODE] = Tax::ASSOCIATION_ITEM_CODE_FOR_QUOTE;
            $taxables[] = $taxable;
        }

        $address->setAssociatedTaxables($taxables);
        $total->setData('gw_item_count', $count);

        return $this;
    }

    /**
     * One taxable thing as the tax collector reads it.
     *
     * @param string $type
     * @param string $code
     * @param float[] $amounts Price in the cart's currency and in the base one.
     * @param float $qty
     * @param int $taxClassId
     * @return array<string, mixed>
     */
    private function taxable(string $type, string $code, array $amounts, float $qty, int $taxClassId): array
    {
        return [
            Tax::KEY_ASSOCIATED_TAXABLE_TYPE => $type,
            Tax::KEY_ASSOCIATED_TAXABLE_CODE => $code,
            Tax::KEY_ASSOCIATED_TAXABLE_UNIT_PRICE => $amounts[0],
            Tax::KEY_ASSOCIATED_TAXABLE_BASE_UNIT_PRICE => $amounts[1],
            Tax::KEY_ASSOCIATED_TAXABLE_QUANTITY => $qty,
            Tax::KEY_ASSOCIATED_TAXABLE_TAX_CLASS_ID => $taxClassId,
            Tax::KEY_ASSOCIATED_TAXABLE_PRICE_INCLUDES_TAX => false,
        ];
    }
}
