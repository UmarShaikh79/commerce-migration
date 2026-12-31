<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Mapper;

use CommerceMigration\CompanyCredit\Data\HistoryEntry;
use CommerceMigration\CompanyCredit\Service\ActorName;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * History rows to entries that can be shown.
 */
class HistoryMapper
{
    /** @var ActorName */
    private ActorName $actorName;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param ActorName $actorName
     * @param Json $json
     */
    public function __construct(ActorName $actorName, Json $json)
    {
        $this->actorName = $actorName;
        $this->json = $json;
    }

    /**
     * Map a row.
     *
     * @param array $row
     * @return HistoryEntry
     */
    public function map(array $row): HistoryEntry
    {
        $type = (int) $row['type'];
        [$inCredit, $inOperation] = $this->amounts($row);

        return new HistoryEntry([
            'id' => $row['entity_id'],
            'type' => $type,
            'date' => $row['datetime'],
            'operation' => $this->operationName($type),
            'amount' => $row['amount'],
            'amount_currency' => $row['currency_operation'] ?: $row['currency_credit'],
            'credit_amount' => $inCredit,
            'operation_amount' => $inOperation,
            'balance' => $row['balance'],
            'available' => $row['available_credit'],
            'limit' => $row['credit_limit'],
            'currency' => $row['currency_credit'],
            'reference' => $row['custom_reference_number'],
            'comment' => $this->comment((string) $row['comment']),
            'actor' => $this->actorName->of((int) $row['user_type'], (int) $row['user_id']),
            'actor_type' => $row['user_type'],
        ]);
    }

    /**
     * The amount in the credit currency and in the currency of the operation, from the stored rates.
     *
     * @param array $row
     * @return float[]
     */
    private function amounts(array $row): array
    {
        $amount = (float) $row['amount'];
        $rate = (float) ($row['rate'] ?? 0) ?: 1.0;
        $rateCredit = (float) ($row['rate_credit'] ?? 0);
        if ($rateCredit) {
            return [$amount * $rateCredit, $amount * $rate];
        }

        $operation = $row['currency_operation'] ?: $row['currency_credit'];
        if ($operation === $row['currency_credit']) {
            return [$amount, $amount];
        }

        return [$amount / $rate, $amount];
    }

    /**
     * The stored comment in words. Older rows may hold plain text.
     *
     * @param string $stored
     * @return string
     */
    private function comment(string $stored): string
    {
        if ($stored === '') {
            return '';
        }

        try {
            $comment = $this->json->unserialize($stored);
        } catch (\InvalidArgumentException $exception) {
            return $stored;
        }

        if (!is_array($comment)) {
            return $stored;
        }

        $lines = [];
        $system = $comment['system'] ?? [];
        if (isset($system['order'])) {
            $lines[] = (string) __('Order # %1', $system['order']);
        }

        if (isset($system['exceed_limit'])) {
            $lines[] = (string) __(
                $system['exceed_limit']['value']
                    ? '%1 made an update. Exceeding the limit is now allowed for %2.'
                    : '%1 made an update. Exceeding the limit is no longer allowed for %2.',
                $system['exceed_limit']['user_name'] ?? '',
                $system['exceed_limit']['company_name'] ?? ''
            );
        }

        if (isset($system['update_currency'])) {
            $lines[] = (string) __(
                '%1 changed the credit currency from %2 to %3 at a rate of %4.',
                $system['update_currency']['user_name'] ?? '',
                $system['update_currency']['currency_from'] ?? '',
                $system['update_currency']['currency_to'] ?? '',
                $system['update_currency']['currency_rate'] ?? ''
            );
        }

        if (!empty($comment['custom'])) {
            $lines[] = (string) $comment['custom'];
        }

        return implode("\n", $lines);
    }

    /**
     * What happened, as the account and admin pages name it.
     *
     * @param int $type
     * @return string
     */
    private function operationName(int $type): string
    {
        return (string) match ($type) {
            1 => __('Allocated'),
            3 => __('Purchased'),
            4 => __('Reimbursed'),
            5 => __('Refunded'),
            6 => __('Reverted'),
            default => __('Updated'),
        };
    }
}
