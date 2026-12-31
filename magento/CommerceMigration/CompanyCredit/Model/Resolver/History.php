<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\Resolver;

use CommerceMigration\CompanyCredit\Data\HistoryEntry;
use CommerceMigration\CompanyCredit\Service\CompanyResolver;
use CommerceMigration\CompanyCredit\Service\HistoryList;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Credit history of the signed in customer's company.
 */
class History implements ResolverInterface
{
    private const TYPES = [
        1 => 'ALLOCATION', 2 => 'UPDATE', 3 => 'PURCHASE', 4 => 'REIMBURSEMENT', 5 => 'REFUND', 6 => 'REVERT',
    ];

    /** @var CompanyResolver */
    private CompanyResolver $companies;

    /** @var HistoryList */
    private HistoryList $history;

    /**
     * Constructor.
     *
     * @param CompanyResolver $companies
     * @param HistoryList $history
     */
    public function __construct(CompanyResolver $companies, HistoryList $history)
    {
        $this->companies = $companies;
        $this->history = $history;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $companyId = $this->companies->companyFor((int) $context->getUserId(), 'Magento_Company::credit_history');
        if ($companyId === 0) {
            return null;
        }

        $page = max(1, (int) ($args['currentPage'] ?? 1));
        $size = max(1, (int) ($args['pageSize'] ?? 20));
        $filters = [];
        if (!empty($args['filter']['operation_type'])) {
            $filters['type'] = array_search($args['filter']['operation_type'], self::TYPES, true);
        }

        if (!empty($args['filter']['custom_reference_number'])) {
            $filters['custom_reference_number'] = $args['filter']['custom_reference_number'];
        }

        $total = $this->history->count($companyId, $filters);
        $entries = $this->history->page($companyId, $page, $size, $filters);

        return [
            'items' => array_map(fn (HistoryEntry $entry): array => $this->item($entry), $entries),
            'total_count' => $total,
            'page_info' => ['page_size' => $size, 'current_page' => $page, 'total_pages' => (int) ceil($total / $size)],
        ];
    }

    /**
     * One entry in the shape of the schema.
     *
     * @param HistoryEntry $entry
     * @return array
     */
    private function item(HistoryEntry $entry): array
    {
        $money = static fn (float $amount, string $currency): array => ['value' => $amount, 'currency' => $currency];
        $currency = $entry->getCurrency();

        return [
            'date' => $entry->getDate(),
            'type' => self::TYPES[$entry->getType()] ?? 'UPDATE',
            'amount' => $money($entry->getAmount(), $entry->getAmountCurrency()),
            'balance' => [
                'credit_limit' => $money($entry->getLimit(), $currency),
                'outstanding_balance' => $money($entry->getBalance(), $currency),
                'available_credit' => $money($entry->getAvailable(), $currency),
            ],
            'custom_reference_number' => $entry->getReference(),
            'updated_by' => [
                'name' => $entry->getActor(),
                'type' => $entry->getActorType() === 3 ? 'CUSTOMER' : 'ADMIN',
            ],
        ];
    }
}
