<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model;

use Magento\Authorization\Model\UserContextInterface;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\ValidationConfigResolverInterface;
use Magento\ReCaptchaValidationApi\Api\Data\ValidationConfigInterface;
use Magento\ReCaptchaWebapiApi\Api\Data\EndpointInterface;
use Magento\ReCaptchaWebapiApi\Api\WebapiValidationConfigProviderInterface;

/**
 * Asks for the registration captcha on the createCompany mutation as well.
 */
class CaptchaWebapiConfig implements WebapiValidationConfigProviderInterface
{
    private const CAPTCHA = 'company_create';

    private const MUTATION = 'createCompany';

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
     * @inheritDoc
     */
    public function getConfigFor(EndpointInterface $endpoint): ?ValidationConfigInterface
    {
        if ($endpoint->getName() !== self::MUTATION) {
            return null;
        }

        if ($this->userContext->getUserType() === UserContextInterface::USER_TYPE_INTEGRATION) {
            return null;
        }

        if (!$this->isEnabled->isCaptchaEnabledFor(self::CAPTCHA)) {
            return null;
        }

        return $this->configResolver->get(self::CAPTCHA);
    }
}
