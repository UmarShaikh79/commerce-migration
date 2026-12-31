<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use CommerceMigration\GiftCard\Model\Resolver\Money;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\CodeAttemptGuard;
use CommerceMigration\GiftCard\Service\RedeemService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Turns a gift card into store credit of the signed in customer.
 */
class Redeem implements ResolverInterface
{
    /** @var RedeemService */
    private RedeemService $redeemer;

    /** @var AccountReader */
    private AccountReader $reader;

    /** @var CodeAttemptGuard */
    private CodeAttemptGuard $guard;

    /** @var Money */
    private Money $money;

    /**
     * Constructor.
     *
     * @param RedeemService $redeemer
     * @param AccountReader $reader
     * @param CodeAttemptGuard $guard
     * @param Money $money
     */
    public function __construct(
        RedeemService $redeemer,
        AccountReader $reader,
        CodeAttemptGuard $guard,
        Money $money
    ) {
        $this->redeemer = $redeemer;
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
        if (!$context->getUserId()) {
            throw new GraphQlAuthorizationException(__('Sign in first.'));
        }

        $code = trim((string) ($args['input']['gift_card_code'] ?? ''));
        $store = $context->getExtensionAttributes()->getStore();
        $customerId = (int) $context->getUserId();
        try {
            $this->guard->run(function () use ($code, $customerId, $store): void {
                $this->redeemer->redeem($code, $customerId, (int) $store->getWebsiteId());
            });
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()), $exception);
        }

        $account = $this->reader->findByCode($code);

        return [
            'code' => $account->getCode(),
            'expiration_date' => $account->getDateExpires(),
            'balance' => $this->money->fromBase($account->getBalance(), $store),
        ];
    }
}
