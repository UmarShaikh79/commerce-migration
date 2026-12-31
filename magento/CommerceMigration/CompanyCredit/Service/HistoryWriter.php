<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\CompanyCredit\Data\Credit;
use CommerceMigration\CompanyCredit\Data\Operation;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Writes one row of the credit history, with the columns as Commerce fills them.
 */
class HistoryWriter
{
    /** @var CreditResource */
    private CreditResource $resource;

    /** @var ExchangeRate */
    private ExchangeRate $rates;

    /** @var UserContextInterface */
    private UserContextInterface $userContext;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param CreditResource $resource
     * @param ExchangeRate $rates
     * @param UserContextInterface $userContext
     * @param Json $json
     */
    public function __construct(
        CreditResource $resource,
        ExchangeRate $rates,
        UserContextInterface $userContext,
        Json $json
    ) {
        $this->resource = $resource;
        $this->rates = $rates;
        $this->userContext = $userContext;
        $this->json = $json;
    }

    /**
     * Record an operation and the figures after it.
     *
     * @param Credit $after
     * @param Operation $operation
     * @return int History row id.
     */
    public function write(Credit $after, Operation $operation): int
    {
        $currency = $after->getCurrency();
        $base = $operation->getCurrency() !== '' ? $operation->getCurrency() : $currency;
        $shown = $operation->getOrderCurrency();
        // Converted only when the order was shown in another currency than the one it was charged in.
        $converted = $shown !== '' && $shown !== $base;
        $used = $converted ? $shown : $base;
        $reference = $operation->getReference();

        $row = [
            'company_credit_id' => $after->getId(),
            'user_id' => $this->userContext->getUserId() ?: null,
            'user_type' => (int) $this->userContext->getUserType(),
            'currency_credit' => $currency,
            'currency_operation' => $used,
            'rate' => $this->rate($converted ? $base : $currency, $used),
            'amount' => $this->decimal($operation->getAmount()),
            'balance' => $this->decimal($after->getBalance()),
            'credit_limit' => $this->decimal((float) $after->getLimit()),
            'available_credit' => $this->decimal($after->getAvailable()),
            'type' => $operation->getType(),
            'purchase_order' => $reference,
            'custom_reference_number' => $reference,
            'comment' => $operation->getComment() === [] ? '' : $this->json->serialize($operation->getComment()),
        ];
        // Left to the column's default unless the order was shown in another currency.
        if ($converted) {
            $row['rate_credit'] = $this->rate($base, $currency);
        }

        return $this->resource->addHistory($row);
    }

    /**
     * Rate as stored.
     *
     * @param string $from
     * @param string $to
     * @return string
     */
    private function rate(string $from, string $to): string
    {
        // A missing rate must not stop the operation: the figures are already in the credit currency.
        return number_format($this->rates->find($from, $to), 12, '.', '');
    }

    /**
     * Amount as stored.
     *
     * @param float $value
     * @return string
     */
    private function decimal(float $value): string
    {
        return number_format($value, 4, '.', '');
    }
}
