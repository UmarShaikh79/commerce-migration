<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Export;

use CommerceMigration\GiftCard\Model\ResourceModel\Amounts;
use CommerceMigration\GiftCard\Model\Source\CardType;
use Magento\CatalogImportExport\Model\Export\RowCustomizerInterface;
use Magento\ImportExport\Model\Import;

/**
 * Adds the gift card columns to the product export.
 */
class GiftCardColumns implements RowCustomizerInterface
{
    private const PREFIX = 'giftcard_';

    private const PLAIN = ['allow_open_amount', 'open_amount_min', 'open_amount_max'];

    private const FOLLOWS_CONFIG = ['is_redeemable', 'lifetime', 'allow_message', 'email_template'];

    private const TYPES = [CardType::VIRTUAL => 'virtual', CardType::PHYSICAL => 'physical',
        CardType::COMBINED => 'combined'];

    /** @var Amounts */
    private Amounts $amounts;

    /** @var array<int, array<string, mixed>> */
    private array $rows = [];

    /**
     * Constructor.
     *
     * @param Amounts $amounts
     */
    public function __construct(Amounts $amounts)
    {
        $this->amounts = $amounts;
    }

    /**
     * @inheritdoc
     */
    public function prepareData($collection, $productIds)
    {
        $cards = clone $collection;
        $cards->addAttributeToFilter('entity_id', ['in' => $productIds])
            ->addAttributeToFilter('type_id', ['eq' => 'giftcard']);
        foreach ($cards as $product) {
            $this->rows[(int) $product->getId()] = $this->values($product);
        }

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function addHeaderColumns($columns)
    {
        $columns = array_merge($columns, ['giftcard_type', 'giftcard_amount']);
        foreach (self::PLAIN as $code) {
            $columns[] = self::PREFIX . $code;
        }

        foreach (self::FOLLOWS_CONFIG as $code) {
            $columns[] = 'use_config_' . $code;
            $columns[] = self::PREFIX . $code;
        }

        return array_values(array_unique($columns));
    }

    /**
     * @inheritdoc
     */
    public function addData($dataRow, $productId)
    {
        return array_merge($dataRow, $this->rows[(int) $productId] ?? []);
    }

    /**
     * @inheritdoc
     */
    public function getAdditionalRowsCount($additionalRowsCount, $productId)
    {
        return $additionalRowsCount;
    }

    /**
     * Values the gift card columns.
     *
     * @param \Magento\Catalog\Model\Product $product
     * @return array<string, mixed>
     */
    private function values($product): array
    {
        $amounts = array_column($this->amounts->rows((int) $product->getId()), 'value');
        $values = [
            'giftcard_type' => self::TYPES[(int) $product->getData('giftcard_type')] ?? '',
            'giftcard_amount' => implode(
                Import::DEFAULT_GLOBAL_MULTI_VALUE_SEPARATOR,
                array_map('floatval', $amounts)
            ),
        ];
        foreach (self::PLAIN as $code) {
            $values[self::PREFIX . $code] = $product->getData($code);
        }

        foreach (self::FOLLOWS_CONFIG as $code) {
            $followsConfig = $product->getData('use_config_' . $code);
            $values['use_config_' . $code] = $followsConfig;
            if ($followsConfig) {
                continue;
            }

            if ($product->getData($code) === null) {
                continue;
            }

            $values[self::PREFIX . $code] = $product->getData($code);
        }

        return $values;
    }
}
