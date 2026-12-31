<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model;

use Magento\Authorization\Model\UserContextInterface;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\ValidationConfigResolverInterface;
use Magento\ReCaptchaValidationApi\Api\Data\ValidationConfigInterface;
use Magento\ReCaptchaWebapiApi\Api\Data\EndpointInterface;
use Magento\ReCaptchaWebapiApi\Api\WebapiValidationConfigProviderInterface;

/**
 * The reCAPTCHA of the API calls that try a gift card code; admin and integration calls are left alone.
 *
 * Magento checks GraphQL mutations only, so the balance query relies on the wrong code limit.
 */
class CaptchaWebapiConfig implements WebapiValidationConfigProviderInterface
{
    private const CAPTCHA = 'giftcard';

    private const METHODS = ['saveByQuoteId', 'checkGiftCard'];

    private const SERVICES = [
        \CommerceMigration\GiftCard\Api\GiftCardAccountManagementInterface::class,
        \CommerceMigration\GiftCard\Api\GuestGiftCardAccountManagementInterface::class,
    ];

    private const RESOLVERS = [
        \CommerceMigration\GiftCard\Model\Resolver\Apply::class,
        \CommerceMigration\GiftCard\Model\Resolver\Redeem::class,
    ];

    /** @var IsCaptchaEnabledInterface */
    private IsCaptchaEnabledInterface $isEnabled;

    /** @var ValidationConfigResolverInterface */
    private ValidationConfigResolverInterface $configResolver;

    /** @var UserContextInterface */
    private UserContextInterface $userContext;

    /**
     * Constructor.
     *
     * @param IsCaptchaEnabledInterface $isEnabled
     * @param ValidationConfigResolverInterface $configResolver
     * @param UserContextInterface $userContext
     */
    public function __construct(
        IsCaptchaEnabledInterface $isEnabled,
        ValidationConfigResolverInterface $configResolver,
        UserContextInterface $userContext
    ) {
        $this->isEnabled = $isEnabled;
        $this->configResolver = $configResolver;
        $this->userContext = $userContext;
    }

    /**
     * @inheritdoc
     */
    public function getConfigFor(EndpointInterface $endpoint): ?ValidationConfigInterface
    {
        if (!$this->triesCode($endpoint)) {
            return null;
        }

        if ($this->isTrusted()) {
            return null;
        }

        if (!$this->isEnabled->isCaptchaEnabledFor(self::CAPTCHA)) {
            return null;
        }

        return $this->configResolver->get(self::CAPTCHA);
    }

    /**
     * Tries code.
     *
     * @param EndpointInterface $endpoint
     * @return bool
     */
    private function triesCode(EndpointInterface $endpoint): bool
    {
        if (in_array($endpoint->getServiceClass(), self::RESOLVERS, true)) {
            return true;
        }

        return in_array($endpoint->getServiceClass(), self::SERVICES, true)
            && in_array($endpoint->getServiceMethod(), self::METHODS, true);
    }

    /**
     * Tells whether it is trusted.
     *
     * @return bool
     */
    private function isTrusted(): bool
    {
        return in_array(
            (int) $this->userContext->getUserType(),
            [UserContextInterface::USER_TYPE_ADMIN, UserContextInterface::USER_TYPE_INTEGRATION],
            true
        );
    }
}
