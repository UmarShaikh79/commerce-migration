<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Model\Resolver;

use CommerceMigration\StoreCredit\Model\Config;
use CommerceMigration\StoreCredit\Model\ResourceModel\Balance;
use CommerceMigration\StoreCredit\Service\BalanceService;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Framework\Pricing\PriceCurrencyInterface;

/**
 * The customer's store credit history, a page at a time.
 */
class History implements ResolverInterface
{
    /** @var \CommerceMigration\StoreCredit\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\StoreCredit\Service\BalanceService */
    private BalanceService $balances;

    /** @var \CommerceMigration\StoreCredit\Model\ResourceModel\Balance */
    private Balance $resource;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param BalanceService $balances
     * @param Balance $resource
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(
        Config $config,
        BalanceService $balances,
        Balance $resource,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->config = $config;
        $this->balances = $balances;
        $this->resource = $resource;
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

        $pageSize = (int) ($args['pageSize'] ?? 20);
        $currentPage = (int) ($args['currentPage'] ?? 1);
        if ($pageSize < 1) {
            throw new GraphQlInputException(__('pageSize value must be greater than 0.'));
        }

        if ($currentPage < 1) {
            throw new GraphQlInputException(__('currentPage value must be greater than 0.'));
        }

        $store = $context->getExtensionAttributes()->getStore();
        $websiteId = (int) $store->getWebsiteId();
        if (!$this->config->isEnabled($websiteId)) {
            return null;
        }

        if (!$this->config->showHistory()) {
            return null;
        }

        $balanceId = $this->balances->get((int) $context->getUserId(), $websiteId)->getBalanceId();
        $total = $balanceId === 0 ? 0 : $this->resource->countHistory($balanceId);
        $pages = (int) ceil($total / $pageSize);
        if ($total > 0) {
            if ($currentPage > $pages) {
                throw new GraphQlInputException(
                    __('currentPage value %1 specified is greater than the number of pages available.', $pages)
                );
            }
        }

        $rows = $total === 0 ? [] : $this->resource->history($balanceId, $pageSize, ($currentPage - 1) * $pageSize);
        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->item($row, $store);
        }

        return [
            'items' => $items,
            'page_info' => ['current_page' => $currentPage, 'page_size' => $pageSize, 'total_pages' => $pages],
            'total_count' => $total,
        ];
    }

    /**
     * One history entry.
     *
     * @param array<string,mixed> $row
     * @param \Magento\Store\Api\Data\StoreInterface $store
     * @return array<string, mixed>
     */
    private function item(array $row, $store): array
    {
        $names = [
            BalanceService::UPDATED => __('Updated'),
            BalanceService::CREATED => __('Created'),
            BalanceService::USED => __('Used'),
            BalanceService::REFUNDED => __('Refunded'),
            BalanceService::REVERTED => __('Reverted'),
        ];
        $currency = $store->getCurrentCurrency()->getCode();

        return [
            'action' => (string) ($names[(int) $row['action']] ?? ''),
            'balance_change' => [
                'value' => $this->priceCurrency->convert((float) $row['balance_delta'], $store),
                'currency' => $currency,
            ],
            'actual_balance' => [
                'value' => $this->priceCurrency->convert((float) $row['balance_amount'], $store),
                'currency' => $currency,
            ],
            'date_time_changed' => $row['updated_at'],
        ];
    }
}
