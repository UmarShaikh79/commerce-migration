<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model;

use CommerceMigration\GiftCard\Model\ResourceModel\Amounts;
use CommerceMigration\GiftCard\Model\Source\CardType;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * What one gift card product offers, with "use config" values taken from the settings.
 */
class ProductSettings
{
    private const PATH = 'giftcard/general/';

    /** @var Amounts */
    private Amounts $amounts;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param Amounts $amounts
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(Amounts $amounts, ScopeConfigInterface $scopeConfig)
    {
        $this->amounts = $amounts;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Type the product settings.
     *
     * @param Product $product
     * @return int
     */
    public function type(Product $product): int
    {
        return (int) $product->getData('giftcard_type');
    }

    /**
     * Tells whether it is sent by email.
     *
     * @param Product $product
     * @return bool
     */
    public function isSentByEmail(Product $product): bool
    {
        return $this->type($product) !== CardType::PHYSICAL;
    }

    /**
     * Fixed amounts in the base currency.
     *
     * @param Product $product
     * @return float[]
     */
    public function amounts(Product $product): array
    {
        $websiteId = (int) $product->getStore()->getWebsiteId();

        return $this->amounts->values((int) $product->getId(), $websiteId);
    }

    /**
     * Tells whether it is open amount.
     *
     * @param Product $product
     * @return bool
     */
    public function isOpenAmount(Product $product): bool
    {
        return (bool) $product->getData('allow_open_amount');
    }

    /**
     * Open minimum.
     *
     * @param Product $product
     * @return float
     */
    public function openMinimum(Product $product): float
    {
        return (float) $product->getData('open_amount_min');
    }

    /**
     * Zero means no maximum.
     *
     * @param Product $product
     * @return float
     */
    public function openMaximum(Product $product): float
    {
        return (float) $product->getData('open_amount_max');
    }

    /**
     * Tells whether it is message allowed.
     *
     * @param Product $product
     * @return bool
     */
    public function isMessageAllowed(Product $product): bool
    {
        return (bool) $this->value($product, 'allow_message');
    }

    /**
     * Tells whether it is redeemable.
     *
     * @param Product $product
     * @return bool
     */
    public function isRedeemable(Product $product): bool
    {
        return (bool) $this->value($product, 'is_redeemable');
    }

    /**
     * Days a card stays valid; zero means for ever.
     *
     * @param Product $product
     * @return int
     */
    public function lifetime(Product $product): int
    {
        return (int) $this->value($product, 'lifetime');
    }

    /**
     * Email template.
     *
     * @param Product $product
     * @return string
     */
    public function emailTemplate(Product $product): string
    {
        return (string) $this->value($product, 'email_template', 'giftcard/email/template');
    }

    /**
     * Value the product settings.
     *
     * @param Product $product
     * @param string $code
     * @param string|null $path
     * @return mixed
     */
    private function value(Product $product, string $code, ?string $path = null)
    {
        $own = $product->getData($code);
        if (!$product->getData('use_config_' . $code)) {
            if ($own !== null) {
                return $own;
            }
        }

        return $this->scopeConfig->getValue($path ?? self::PATH . $code, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Message max length.
     *
     * @return int
     */
    public function messageMaxLength(): int
    {
        $length = (int) $this->scopeConfig->getValue(self::PATH . 'message_max_length', ScopeInterface::SCOPE_STORE);

        return $length > 0 ? $length : 255;
    }
}
