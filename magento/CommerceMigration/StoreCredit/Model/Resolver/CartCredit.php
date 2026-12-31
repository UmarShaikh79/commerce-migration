<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Model\Resolver;

use CommerceMigration\StoreCredit\Model\Config;
use CommerceMigration\StoreCredit\Service\BalanceService;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Framework\Pricing\PriceCurrencyInterface;

/**
 * Store credit used on a cart.
 */
class CartCredit implements ResolverInterface
{
    /** @var \CommerceMigration\StoreCredit\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\StoreCredit\Service\BalanceService */
    private BalanceService $balances;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param BalanceService $balances
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(
        Config $config,
        BalanceService $balances,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->config = $config;
        $this->balances = $balances;
        $this->priceCurrency = $priceCurrency;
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
            throw new GraphQlAuthorizationException(__('Please specify a valid customer'));
        }

        $store = $context->getExtensionAttributes()->getStore();
        $currency = $store->getCurrentCurrency()->getCode();
        $used = (float) $value['model']->getData('customer_balance_amount_used');
        $applied = ['value' => $used, 'currency' => $currency];
        if (!$this->config->isEnabled((int) $store->getWebsiteId())) {
            return ['enabled' => false, 'current_balance' => null, 'applied_balance' => $applied];
        }

        $balance = $this->balances->get((int) $context->getUserId(), (int) $store->getWebsiteId());

        return [
            'enabled' => true,
            'current_balance' => [
                'value' => $this->priceCurrency->convert($balance->getAmount(), $store),
                'currency' => $currency,
            ],
            'applied_balance' => $applied,
        ];
    }
}
