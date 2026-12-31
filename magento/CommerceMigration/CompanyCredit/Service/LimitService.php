<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\CompanyCredit\Data\Credit;
use CommerceMigration\CompanyCredit\Data\LimitChange;
use CommerceMigration\CompanyCredit\Data\Operation;
use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;

/**
 * Changes the credit limit, the right to exceed it and the currency, and records it as Commerce does.
 */
class LimitService
{
    /** @var CreditService */
    private CreditService $credits;

    /** @var CreditResource */
    private CreditResource $resource;

    /** @var HistoryWriter */
    private HistoryWriter $history;

    /** @var CreditNotifier */
    private CreditNotifier $notifier;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var ActorName */
    private ActorName $actorName;

    /** @var CreditCurrency */
    private CreditCurrency $currencies;

    /**
     * Constructor.
     *
     * @param CreditService $credits
     * @param CreditResource $resource
     * @param HistoryWriter $history
     * @param CreditNotifier $notifier
     * @param CompanyRepositoryInterface $companies
     * @param ActorName $actorName
     * @param CreditCurrency $currencies
     */
    public function __construct(
        CreditService $credits,
        CreditResource $resource,
        HistoryWriter $history,
        CreditNotifier $notifier,
        CompanyRepositoryInterface $companies,
        ActorName $actorName,
        CreditCurrency $currencies
    ) {
        $this->credits = $credits;
        $this->resource = $resource;
        $this->history = $history;
        $this->notifier = $notifier;
        $this->companies = $companies;
        $this->actorName = $actorName;
        $this->currencies = $currencies;
    }

    /**
     * Apply a change.
     *
     * @param int $companyId
     * @param LimitChange $change
     * @return void
     * @throws CreditException
     */
    public function change(int $companyId, LimitChange $change): void
    {
        if ((float) $change->getLimit() < 0) {
            throw new CreditException(__('The credit limit cannot be negative.'));
        }

        if ($change->getCurrency() !== '') {
            $this->currencies->check($change->getCurrency());
        }

        $written = [];
        $this->credits->inTransaction($companyId, function (Credit $credit) use ($companyId, $change, &$written): void {
            $written = $this->save($companyId, $credit, $change);
        });
        foreach ($written as $historyId) {
            $this->notifier->notify($historyId);
        }
    }

    /**
     * Write the account and its history.
     *
     * @param int $companyId
     * @param Credit $before
     * @param LimitChange $change
     * @return int[] History rows written.
     * @throws CreditException
     */
    private function save(int $companyId, Credit $before, LimitChange $change): array
    {
        $currency = $change->getCurrency() !== '' ? $change->getCurrency() : $before->getCurrency();
        $newCurrency = $currency !== $before->getCurrency();
        if ($newCurrency) {
            if ($change->getRate() <= 0) {
                throw new CreditException(
                    __('Please enter a valid %1/%2 currency rate.', $before->getCurrency(), $currency)
                );
            }
        }

        $rate = $newCurrency ? $change->getRate() : 1.0;
        $limit = $this->limitAfter($before, $change, $rate);

        if ($before->getLimit() === null) {
            if ((float) $limit === 0.0) {
                $limit = null;
            }
        }

        $after = new Credit(
            $before->getId(),
            $limit,
            round($before->getBalance() * $rate, 4),
            $currency,
            $change->isExceedAllowed()
        );
        $this->resource->write($after->getId(), [
            'credit_limit' => $limit,
            'balance' => $after->getBalance(),
            'currency_code' => $currency,
            'exceed_limit' => (int) $after->isExceedAllowed(),
        ]);

        return $this->record($companyId, $before, $after, $change);
    }

    /**
     * History of a change: an update when something differs, and an allocation the first time a limit is given.
     *
     * @param int $companyId
     * @param Credit $before
     * @param Credit $after
     * @param LimitChange $change
     * @return int[]
     */
    private function record(int $companyId, Credit $before, Credit $after, LimitChange $change): array
    {
        $allocated = $before->getLimit() === null && $after->getLimit() > 0;
        $logged = $allocated
            ? new Credit($after->getId(), null, $after->getBalance(), $after->getCurrency(), $after->isExceedAllowed())
            : $after;
        $written = [];
        $system = $this->systemComment($companyId, $before, $after, $change);
        $differs = $system !== [] ?: $logged->getLimit() !== $before->getLimit();
        if ($differs) {
            $comment = $change->getComment() === '' ? [] : ['custom' => $change->getComment()];
            $comment += $system === [] ? [] : ['system' => $system];
            $written[] = $this->history->write($logged, new Operation(0.0, CreditService::UPDATE, '', $comment));
        }

        if ($allocated) {
            $written[] = $this->history->write($after, new Operation(0.0, CreditService::ALLOCATE));
        }

        return $written;
    }

    /**
     * What changed besides the limit.
     *
     * @param int $companyId
     * @param Credit $before
     * @param Credit $after
     * @param LimitChange $change
     * @return array
     */
    private function systemComment(int $companyId, Credit $before, Credit $after, LimitChange $change): array
    {
        $system = [];
        if ($before->getCurrency() !== $after->getCurrency()) {
            $system['update_currency'] = [
                'currency_from' => $before->getCurrency(),
                'currency_to' => $after->getCurrency(),
                'currency_rate' => number_format($change->getRate(), 4),
                'user_name' => $this->actorName->current(),
            ];
        }

        if ($before->isExceedAllowed() !== $after->isExceedAllowed()) {
            $system['exceed_limit'] = [
                'value' => $after->isExceedAllowed(),
                'company_name' => (string) $this->companies->get($companyId)->getCompanyName(),
                'user_name' => $this->actorName->current(),
            ];
        }

        return $system;
    }

    /**
     * The asked limit; without one, the old limit converted to the new currency.
     *
     * @param Credit $before
     * @param LimitChange $change
     * @param float $rate
     * @return float|null
     */
    private function limitAfter(Credit $before, LimitChange $change, float $rate): ?float
    {
        if ($change->getLimit() !== null) {
            return $change->getLimit();
        }

        if ($change->isCleared()) {
            return null;
        }

        if ($before->getLimit() === null) {
            return null;
        }

        return round($before->getLimit() * $rate, 4);
    }
}
