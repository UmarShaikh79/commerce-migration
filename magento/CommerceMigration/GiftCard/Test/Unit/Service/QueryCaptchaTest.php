<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Service\QueryCaptcha;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Validation\ValidationResult;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\ValidationConfigResolverInterface;
use Magento\ReCaptchaValidationApi\Api\ValidatorInterface;
use PHPUnit\Framework\TestCase;

/**
 * The captcha on the gift card balance query.
 */
class QueryCaptchaTest extends TestCase
{
    public function testAWrongAnswerIsRefusedWhenTheCaptchaIsOn(): void
    {
        self::assertFalse($this->captcha(true)->passes());
    }

    public function testNothingIsAskedWhenTheCaptchaIsOff(): void
    {
        self::assertTrue($this->captcha(false)->passes());
    }

    private function captcha(bool $enabled): QueryCaptcha
    {
        $isEnabled = $this->createStub(IsCaptchaEnabledInterface::class);
        $isEnabled->method('isCaptchaEnabledFor')->willReturn($enabled);
        $result = $this->createStub(ValidationResult::class);
        $result->method('isValid')->willReturn(false);
        $validator = $this->createStub(ValidatorInterface::class);
        $validator->method('isValid')->willReturn($result);

        return new QueryCaptcha(
            $isEnabled,
            $this->createStub(ValidationConfigResolverInterface::class),
            $validator,
            $this->createStub(UserContextInterface::class),
            $this->createStub(Http::class)
        );
    }
}
