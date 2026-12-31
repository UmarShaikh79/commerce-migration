<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Model\Quote;

use CommerceMigration\GiftWrapping\Model\Config;
use CommerceMigration\GiftWrapping\Model\ResourceModel\Wrappings;
use CommerceMigration\GiftWrapping\Service\ProductWrapping;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Total as AddressTotal;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;

/**
 * Adds the price of wrapping and of the printed card to the cart.
 */
class PriceTotal extends AbstractTotal
{
    /** @var Wrappings */
    private Wrappings $wrappings;

    /** @var ProductWrapping */
    private ProductWrapping $products;

    /** @var Config */
    private Config $config;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $currency;

    /**
     * Constructor.
     *
     * @param Wrappings $wrappings
     * @param ProductWrapping $products
     * @param Config $config
     * @param PriceCurrencyInterface $currency
     */
    public function __construct(
        Wrappings $wrappings,
        ProductWrapping $products,
        Config $config,
        PriceCurrencyInterface $currency
    ) {
        $this->wrappings = $wrappings;
        $this->products = $products;
        $this->config = $config;
        $this->currency = $currency;
        $this->setCode('commerce_giftwrapping');
    }

    /**
     * @inheritDoc
     */
    public function collect(Quote $quote, ShippingAssignmentInterface $shippingAssignment, AddressTotal $total)
    {
        if ($shippingAssignment->getShipping()->getAddress()->getAddressType() !== Address::TYPE_SHIPPING) {
            return $this;
        }

        $sums = ['gw' => 0.0, 'gw_items' => 0.0, 'gw_card' => 0.0];
        $items = $shippingAssignment->getItems();
        foreach ($items as $item) {
            $item->addData(['gw_base_price' => null, 'gw_price' => null]);
            if ($item->getParentItem()) {
                continue;
            }

            if (!$item->getData('gw_id')) {
                continue;
            }

            if ($item->getProduct()->isVirtual()) {
                continue;
            }

            $price = $this->products->price($item->getProduct()) ?? $this->priceOf((int) $item->getData('gw_id'));
            $item->addData(['gw_base_price' => $price, 'gw_price' => $this->convert($price, $quote)]);
            $sums['gw_items'] += $price * $item->getQty();
        }

        if ($items !== []) {
            if ($quote->getData('gw_id')) {
                $sums['gw'] = $this->priceOf((int) $quote->getData('gw_id'));
            }
        }

        if ($items !== []) {
            if ($quote->getData('gw_add_card')) {
                $sums['gw_card'] = $this->config->cardPrice((int) $quote->getStoreId());
            }
        }

        $values = [
            'gw_id' => $quote->getData('gw_id'),
            'gw_add_card' => $quote->getData('gw_add_card'),
            'gw_allow_gift_receipt' => $quote->getData('gw_allow_gift_receipt'),
        ];
        foreach ($sums as $prefix => $base) {
            $values[$prefix . '_base_price'] = $base;
            $values[$prefix . '_price'] = $this->convert($base, $quote);
        }

        $total->addData($values);
        $quote->addData($values);
        $total->setTotalAmount($this->getCode(), $values['gw_price'] + $values['gw_items_price']
            + $values['gw_card_price']);
        $total->setBaseTotalAmount($this->getCode(), array_sum($sums));

        return $this;
    }

    /**
     * Price of a design; nothing when it no longer exists.
     *
     * @param int $wrappingId
     * @return float
     */
    private function priceOf(int $wrappingId): float
    {
        $wrapping = $this->wrappings->find($wrappingId);

        return $wrapping === null ? 0.0 : $wrapping->price;
    }

    /**
     * A base price in the cart's currency.
     *
     * @param float $base
     * @param Quote $quote
     * @return float
     */
    private function convert(float $base, Quote $quote): float
    {
        return (float) $this->currency->convert($base, $quote->getStore());
    }
}
