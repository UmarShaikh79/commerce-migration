<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Model\Resolver\Money;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\CodeAttemptGuard;
use CommerceMigration\GiftCard\Service\QueryCaptcha;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Balance of one gift card.
 */
class AccountQuery implements ResolverInterface
{
    /** @var QueryCaptcha */
    private QueryCaptcha $captcha;

    /** @var AccountReader */
    private AccountReader $reader;

    /** @var CodeAttemptGuard */
    private CodeAttemptGuard $guard;

    /** @var Money */
    private Money $money;

    /**
     * Constructor.
     *
     * @param AccountReader $reader
     * @param CodeAttemptGuard $guard
     * @param Money $money
     * @param QueryCaptcha $captcha
     */
    public function __construct(
        AccountReader $reader,
        CodeAttemptGuard $guard,
        Money $money,
        QueryCaptcha $captcha
    ) {
        $this->captcha = $captcha;
        $this->reader = $reader;
        $this->guard = $guard;
        $this->money = $money;
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        $code = trim((string) ($args['input']['gift_card_code'] ?? ''));
        if ($code === '') {
            throw new GraphQlInputException(__('Enter a gift card code.'));
        }

        if (!$this->captcha->passes()) {
            throw new GraphQlInputException(__('ReCaptcha validation failed, please try again'));
        }

        $store = $context->getExtensionAttributes()->getStore();
        try {
            return $this->guard->run(function () use ($code, $store): array {
                $account = $this->reader->findByCode($code);
                if ($account === null) {
                    throw new BalanceException(__('The gift card code is either incorrect or expired.'));
                }

                if ($this->reader->problem($account, (int) $store->getWebsiteId()) !== '') {
                    throw new BalanceException(__('The gift card code is either incorrect or expired.'));
                }

                return [
                    'code' => $account->getCode(),
                    'expiration_date' => $account->getDateExpires(),
                    'balance' => $this->money->fromBase($account->getBalance(), $store),
                ];
            });
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()), $exception);
        }
    }
}
