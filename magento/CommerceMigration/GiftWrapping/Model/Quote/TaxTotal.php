<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Model\Quote;

use CommerceMigration\GiftWrapping\Service\TotalLines;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Total as AddressTotal;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;

/**
 * Records the tax the tax calculation put on wrapping and card, and shows them in the cart totals.
 */
class TaxTotal extends AbstractTotal
{
    /** @var TotalLines */
    private TotalLines $lines;

    /**
     * Constructor.
     *
     * @param TotalLines $lines
     */
    public function __construct(TotalLines $lines)
    {
        $this->lines = $lines;
        $this->setCode('commerce_giftwrapping_tax');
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

        $details = (array) $total->getExtraTaxableDetails();
        $values = [];
        foreach ([TaxableTotal::ORDER => 'gw', TaxableTotal::CARD => 'gw_card'] as $type => $prefix) {
            $values += $this->single($details[$type] ?? [], $prefix);
        }

        $values += $this->items($details[TaxableTotal::ITEM] ?? [], $shippingAssignment->getItems());
        $total->addData($values);
        $quote->addData($values);

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function fetch(Quote $quote, AddressTotal $total)
    {
        return $this->lines->cart($total, (int) $quote->getStoreId());
    }

    /**
     * Tax of the order wrapping or of the card.
     *
     * @param array<string,array<int,array<string,mixed>>> $detail
     * @param string $prefix
     * @return array<string, float|null>
     */
    private function single(array $detail, string $prefix): array
    {
        $found = $detail ? reset($detail)[0] : null;

        return [
            $prefix . '_tax_amount' => $found['row_tax'] ?? null,
            $prefix . '_base_tax_amount' => $found['base_row_tax'] ?? null,
            $prefix . '_price_incl_tax' => $found['price_incl_tax'] ?? null,
            $prefix . '_base_price_incl_tax' => $found['base_price_incl_tax'] ?? null,
        ];
    }

    /**
     * Tax of the wrapped lines; each line keeps its tax per unit.
     *
     * @param array<int|string,array<int,array<string,mixed>>> $details
     * @param \Magento\Quote\Model\Quote\Item[] $items
     * @return array<string, float>
     */
    private function items(array $details, array $items): array
    {
        $byCode = [];
        foreach ($details as $rows) {
            foreach ($rows as $row) {
                $byCode[$row['code']] = $row;
            }
        }

        $sums = ['gw_items_tax_amount' => 0.0, 'gw_items_base_tax_amount' => 0.0,
            'gw_items_price_incl_tax' => 0.0, 'gw_items_base_price_incl_tax' => 0.0];
        $count = 0;
        foreach ($items as $item) {
            $item->addData(['gw_tax_amount' => null, 'gw_base_tax_amount' => null]);
            if ($item->getParentItem()) {
                continue;
            }

            if ((float) $item->getData('gw_base_price') <= 0) {
                continue;
            }

            $row = $byCode[TaxableTotal::ITEM . (++$count)] ?? null;
            if ($row === null) {
                continue;
            }

            $qty = (float) $item->getQty();
            $item->addData([
                'gw_tax_amount' => $row['row_tax'] / $qty,
                'gw_base_tax_amount' => $row['base_row_tax'] / $qty,
            ]);
            $sums['gw_items_tax_amount'] += $row['row_tax'];
            $sums['gw_items_base_tax_amount'] += $row['base_row_tax'];
            $sums['gw_items_price_incl_tax'] += $row['price_incl_tax'] * $qty;
            $sums['gw_items_base_price_incl_tax'] += $row['base_price_incl_tax'] * $qty;
        }

        return $sums;
    }
}
