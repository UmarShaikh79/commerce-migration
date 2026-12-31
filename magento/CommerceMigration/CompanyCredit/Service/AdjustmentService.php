<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\CompanyCredit\Data\LimitChange;
use CommerceMigration\CompanyCredit\Data\Operation;
use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * What an administrator does: set a limit, or record a payment received.
 */
class AdjustmentService
{
    /** @var CreditService */
    private CreditService $credits;

    /** @var LimitService */
    private LimitService $limits;

    /** @var CreditResource */
    private CreditResource $resource;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param CreditService $credits
     * @param LimitService $limits
     * @param CreditResource $resource
     * @param Json $json
     */
    public function __construct(
        CreditService $credits,
        LimitService $limits,
        CreditResource $resource,
        Json $json
    ) {
        $this->credits = $credits;
        $this->limits = $limits;
        $this->resource = $resource;
        $this->json = $json;
    }

    /**
     * Change the limit and currency as entered by an administrator.
     *
     * @param int $companyId
     * @param string $limit Empty leaves the company without one.
     * @param bool $exceed
     * @param string $comment
     * @param string $currency Empty keeps the currency.
     * @param string $rate
     * @return void
     * @throws CreditException
     */
    public function limit(
        int $companyId,
        string $limit,
        bool $exceed,
        string $comment = '',
        string $currency = '',
        string $rate = ''
    ): void {
        $limit = str_replace([' ', ','], '', $limit);
        if ($limit !== '') {
            if (!is_numeric($limit)) {
                throw new CreditException(__('Enter the credit limit as a number.'));
            }
        }

        $this->credits->ensureAccount($companyId);
        $this->limits->change($companyId, new LimitChange(
            $limit === '' ? null : (float) $limit,
            $exceed,
            $currency,
            (float) $rate,
            $comment,
            $limit === ''
        ));
    }

    /**
     * Move every account of one currency to another at a given rate, limits and balances alike.
     *
     * @param string $from
     * @param string $to
     * @param string $rate
     * @return int Accounts converted.
     * @throws CreditException
     */
    public function convert(string $from, string $to, string $rate): int
    {
        if ($from === $to) {
            throw new CreditException(__('Enter two different currencies and a rate above zero.'));
        }

        if (strlen($to) !== 3) {
            throw new CreditException(__('Enter two different currencies and a rate above zero.'));
        }

        if (!is_numeric($rate)) {
            throw new CreditException(__('Enter two different currencies and a rate above zero.'));
        }

        if ((float) $rate <= 0) {
            throw new CreditException(__('Enter two different currencies and a rate above zero.'));
        }

        $companies = $this->resource->companiesIn($from);
        foreach ($companies as $companyId) {
            $exceed = $this->credits->get($companyId)->isExceedAllowed();
            $this->limits->change($companyId, new LimitChange(null, $exceed, $to, (float) $rate));
        }

        return count($companies);
    }

    /**
     * Record money received from the company. A negative amount takes a payment back.
     *
     * @param int $companyId
     * @param string $amount
     * @param string $comment
     * @param string $reference
     * @return void
     * @throws CreditException
     */
    public function reimburse(int $companyId, string $amount, string $comment, string $reference = ''): void
    {
        if (!is_numeric($amount)) {
            throw new CreditException(__('Enter the amount received.'));
        }

        if ((float) $amount === 0.0) {
            throw new CreditException(__('Enter the amount received.'));
        }

        $note = $comment === '' ? [] : ['custom' => $comment];
        $operation = new Operation((float) $amount, CreditService::REIMBURSE, '', $note, $reference ?: null);
        $this->credits->apply($companyId, $operation);
    }

    /**
     * Correct the reference number or comment of a payment received.
     *
     * @param int $historyId
     * @param string|null $reference Null keeps it.
     * @param string|null $comment Null keeps it.
     * @return void
     * @throws CreditException
     */
    public function correctReimbursement(int $historyId, ?string $reference, ?string $comment): void
    {
        $entry = $this->resource->entry($historyId);
        if ((int) ($entry['type'] ?? 0) !== CreditService::REIMBURSE) {
            throw new CreditException(__('Only a payment received can be changed.'));
        }

        $row = [];
        if ($reference !== null) {
            $row['purchase_order'] = $reference;
            $row['custom_reference_number'] = $reference;
        }

        if ($comment !== null) {
            $note = $entry['comment'] ? $this->json->unserialize($entry['comment']) : [];
            $note['custom'] = $comment;
            $row['comment'] = $this->json->serialize($note);
        }

        if ($row !== []) {
            $this->resource->updateEntry($historyId, $row);
        }
    }
}
