<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Service;

use CommerceMigration\GiftWrapping\Model\Config;
use Magento\Framework\DataObject;

/**
 * The total rows of wrapping and card, with or without tax as the settings say.
 */
class TotalLines
{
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
    }

    /**
     * Rows of the cart and checkout totals.
     *
     * @param DataObject $source
     * @param int $storeId
     * @return array<int, array{code: string, title: \Magento\Framework\Phrase, value: float}>
     */
    public function cart(DataObject $source, int $storeId): array
    {
        $rows = [];
        foreach ($this->rows($source, 'cart_display', $storeId) as $row) {
            $rows[] = ['code' => $row['code'], 'title' => $row['label'], 'value' => $row['value']];
        }

        return $rows;
    }

    /**
     * Rows for a cart, order, invoice or credit memo.
     *
     * @param DataObject $source
     * @param string $place
     * @param int $storeId
     * @return array<int, array{code: string, label: \Magento\Framework\Phrase, value: float, base: float}>
     */
    public function rows(DataObject $source, string $place, int $storeId): array
    {
        $kinds = [
            'gw' => ['gift_wrapping', __('Gift Wrapping for Order')],
            'gw_items' => ['gift_wrapping', __('Gift Wrapping for Items')],
            'gw_card' => ['printed_card', __('Printed Card')],
        ];
        $rows = [];
        foreach ($kinds as $prefix => [$setting, $label]) {
            $price = (float) $source->getData($prefix . '_price');
            if ($price <= 0) {
                continue;
            }

            $display = $this->config->display($place, $setting, $storeId);
            $code = 'commerce_' . $prefix;
            if ($display !== Config::INCLUDING_TAX) {
                $rows[] = [
                    'code' => $code,
                    'label' => $display === Config::BOTH ? __('%1 (Excl. Tax)', $label) : $label,
                    'value' => $price,
                    'base' => (float) $source->getData($prefix . '_base_price'),
                ];
            }

            if ($display !== Config::EXCLUDING_TAX) {
                $rows[] = [
                    'code' => $code . '_incl',
                    'label' => $display === Config::BOTH ? __('%1 (Incl. Tax)', $label) : $label,
                    'value' => $price + (float) $source->getData($prefix . '_tax_amount'),
                    'base' => (float) $source->getData($prefix . '_base_price')
                        + (float) $source->getData($prefix . '_base_tax_amount'),
                ];
            }
        }

        return $rows;
    }
}
