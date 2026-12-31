<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use CommerceMigration\GiftCard\Mapper\CardListMapper;
use CommerceMigration\GiftCard\Model\Resolver\Money;
use CommerceMigration\GiftCard\Service\AccountReader;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Gift cards applied to a cart.
 */
class AppliedCards implements ResolverInterface
{
    /** @var CardListMapper */
    private CardListMapper $listMapper;

    /** @var AccountReader */
    private AccountReader $reader;

    /** @var Money */
    private Money $money;

    /**
     * Constructor.
     *
     * @param CardListMapper $listMapper
     * @param AccountReader $reader
     * @param Money $money
     */
    public function __construct(
        CardListMapper $listMapper,
        AccountReader $reader,
        Money $money
    ) {
        $this->listMapper = $listMapper;
        $this->reader = $reader;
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
        $cart = $value['model'];
        $store = $context->getExtensionAttributes()->getStore();
        $address = $cart->isVirtual() ? $cart->getBillingAddress() : $cart->getShippingAddress();
        $used = [];
        $stored = $address->getData('used_gift_cards') ?: $address->getData('gift_cards');
        foreach ($this->listMapper->read($stored) as $card) {
            $used[$card->getAccountId()] = $card->getBaseAmount();
        }

        $cards = [];
        foreach ($this->listMapper->read($cart->getData('gift_cards')) as $card) {
            $account = $this->reader->get($card->getAccountId());
            if ($account === null) {
                continue;
            }

            $cards[] = [
                'code' => $account->getCode(),
                'expiration_date' => $account->getDateExpires(),
                'current_balance' => $this->money->fromBase($account->getBalance(), $store),
                'applied_balance' => $this->money->fromBase($used[$card->getAccountId()] ?? 0.0, $store),
            ];
        }

        return $cards;
    }
}
