<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use CommerceMigration\GiftCard\Model\ProductSettings;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * The gift card fields of a product. Amounts are in the base currency.
 */
class ProductField implements ResolverInterface
{
    private const TYPES = ['VIRTUAL', 'PHYSICAL', 'COMBINED'];

    /** @var ProductSettings */
    private ProductSettings $settings;

    /**
     * Constructor.
     *
     * @param ProductSettings $settings
     */
    public function __construct(ProductSettings $settings)
    {
        $this->settings = $settings;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $product = $value['model'];
        switch ($field->getName()) {
            case 'giftcard_type':
                return self::TYPES[$this->settings->type($product)] ?? null;
            case 'giftcard_amounts':
                return $this->amountRows($product);
            case 'is_redeemable':
                return $this->settings->isRedeemable($product);
            case 'lifetime':
                return $this->settings->lifetime($product);
            case 'message_max_length':
                return $this->settings->messageMaxLength();
            case 'gift_card_options':
                return $this->optionFields($product);
            case 'allow_open_amount':
                return $this->settings->isOpenAmount($product);
            case 'open_amount_min':
                return $this->settings->openMinimum($product);
            case 'open_amount_max':
                return $this->settings->openMaximum($product);
            default:
                return $this->settings->isMessageAllowed($product);
        }
    }

    /**
     * Amount rows.
     *
     * @param \Magento\Catalog\Model\Product $product
     * @return array<int, array<string, mixed>>
     */
    private function amountRows($product): array
    {
        $websiteId = (int) $product->getStore()->getWebsiteId();
        $rows = [];
        foreach ($this->settings->amounts($product) as $amount) {
            $rows[] = [
                'uid' => base64_encode('giftcard/giftcard_amount/' . $amount),
                'website_id' => $websiteId,
                'value' => $amount,
                'website_value' => $amount,
            ];
        }

        return $rows;
    }

    /**
     * The fields a buyer fills in, each with the id to send it back under.
     *
     * @param \Magento\Catalog\Model\Product $product
     * @return array<int, array<string, mixed>>
     */
    private function optionFields($product): array
    {
        $byEmail = $this->settings->isSentByEmail($product);
        $fields = ['giftcard_sender_name' => [__('Sender Name'), true]];
        if ($byEmail) {
            $fields['giftcard_sender_email'] = [__('Sender Email'), true];
        }

        $fields['giftcard_recipient_name'] = [__('Recipient Name'), true];
        if ($byEmail) {
            $fields['giftcard_recipient_email'] = [__('Recipient Email'), true];
        }

        if ($this->settings->isMessageAllowed($product)) {
            $fields['giftcard_message'] = [__('Message'), false];
        }

        if ($this->settings->isOpenAmount($product)) {
            $fields['custom_giftcard_amount'] = [__('Custom Giftcard Amount'), false];
        }

        $rows = [];
        foreach ($fields as $key => [$title, $required]) {
            $uid = base64_encode('giftcard/' . $key);
            $rows[] = [
                'type' => 'field',
                'uid' => $uid,
                'title' => (string) $title,
                'required' => $required,
                'sort_order' => count($rows) + 1,
                'value' => [
                    'uid' => $uid,
                    'max_characters' => $key === 'giftcard_message' ? $this->settings->messageMaxLength() : 255,
                ],
            ];
        }

        return $rows;
    }
}
