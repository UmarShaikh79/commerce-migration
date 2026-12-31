<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Block\Checkout;

use Magento\Checkout\Block\Checkout\LayoutProcessorInterface;
use Magento\Framework\Stdlib\ArrayManager;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\UiConfigResolverInterface;

/**
 * Gives the gift card box of the checkout its reCAPTCHA settings, or takes the reCAPTCHA out.
 */
class CaptchaLayoutProcessor implements LayoutProcessorInterface
{
    private const CAPTCHA = 'giftcard';

    private const PATH = 'components/checkout/children/steps/children/billing-step/children/payment'
        . '/children/afterMethods/children/giftcard/children/captcha';

    /** @var IsCaptchaEnabledInterface */
    private IsCaptchaEnabledInterface $isEnabled;

    /** @var UiConfigResolverInterface */
    private UiConfigResolverInterface $configResolver;

    /** @var ArrayManager */
    private ArrayManager $arrays;

    /**
     * Constructor.
     *
     * @param IsCaptchaEnabledInterface $isEnabled
     * @param UiConfigResolverInterface $configResolver
     * @param ArrayManager $arrays
     */
    public function __construct(
        IsCaptchaEnabledInterface $isEnabled,
        UiConfigResolverInterface $configResolver,
        ArrayManager $arrays
    ) {
        $this->isEnabled = $isEnabled;
        $this->configResolver = $configResolver;
        $this->arrays = $arrays;
    }

    /**
     * @inheritdoc
     */
    public function process($jsLayout)
    {
        if (!$this->arrays->exists(self::PATH, $jsLayout)) {
            return $jsLayout;
        }

        if (!$this->isEnabled->isCaptchaEnabledFor(self::CAPTCHA)) {
            return $this->arrays->remove(self::PATH, $jsLayout);
        }

        return $this->arrays->merge(
            self::PATH,
            $jsLayout,
            ['settings' => $this->configResolver->get(self::CAPTCHA)]
        );
    }
}
