<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\Request\Http;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\ValidationConfigResolverInterface;
use Magento\ReCaptchaValidationApi\Api\ValidatorInterface;

/**
 * The gift card captcha for a GraphQL query, which Magento checks on mutations only.
 */
class QueryCaptcha
{
    private const CAPTCHA = 'giftcard';

    /** @var IsCaptchaEnabledInterface */
    private IsCaptchaEnabledInterface $isEnabled;

    /** @var ValidationConfigResolverInterface */
    private ValidationConfigResolverInterface $configResolver;

    /** @var ValidatorInterface */
    private ValidatorInterface $validator;

    /** @var UserContextInterface */
    private UserContextInterface $userContext;

    /** @var Http */
    private Http $request;

    /**
     * Constructor.
     *
     * @param IsCaptchaEnabledInterface $isEnabled
     * @param ValidationConfigResolverInterface $configResolver
     * @param ValidatorInterface $validator
     * @param UserContextInterface $userContext
     * @param Http $request
     */
    public function __construct(
        IsCaptchaEnabledInterface $isEnabled,
        ValidationConfigResolverInterface $configResolver,
        ValidatorInterface $validator,
        UserContextInterface $userContext,
        Http $request
    ) {
        $this->isEnabled = $isEnabled;
        $this->configResolver = $configResolver;
        $this->validator = $validator;
        $this->userContext = $userContext;
        $this->request = $request;
    }

    /**
     * False when the captcha is on and the request does not solve it.
     *
     * @return bool
     */
    public function passes(): bool
    {
        if ($this->userContext->getUserType() === UserContextInterface::USER_TYPE_INTEGRATION) {
            return true;
        }

        if (!$this->isEnabled->isCaptchaEnabledFor(self::CAPTCHA)) {
            return true;
        }

        $answer = (string) $this->request->getHeader('X-ReCaptcha');

        return $this->validator->isValid($answer, $this->configResolver->get(self::CAPTCHA))->isValid();
    }
}
