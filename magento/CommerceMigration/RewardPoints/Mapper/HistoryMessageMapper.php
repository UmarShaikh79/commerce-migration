<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Mapper;

/**
 * The reason shown for a history entry. Entries made by Commerce have no comment, only a code.
 */
class HistoryMessageMapper
{
    /**
     * What a customer reads. An administrator's comment is a private note and is not shown to them.
     *
     * @param array<string,mixed> $row
     * @return string
     */
    public function message(array $row): string
    {
        $action = (int) ($row['action'] ?? -1);
        $comment = (string) ($row['comment'] ?? '');
        $data = json_decode((string) ($row['additional_data'] ?? ''), true);
        $order = (string) ($data['increment_id'] ?? '');
        $messages = [
            0 => __('Updated by moderator'),
            1 => __('Redeemed for order #%1', $order),
            2 => __('Registered as customer'),
            3 => __('Signed up for newsletter'),
            4 => __('Invitation accepted'),
            5 => __('An invited customer placed an order'),
            6 => __('For a product review'),
            8 => __('Earned points for order #%1', $order),
            9 => __('Refunded from order #%1', $order),
            10 => __('Earned promotion extra points from order #%1', $order),
            11 => __('Reverted from incomplete order #%1', $order),
            12 => __('Removed after refund of order #%1', $order),
        ];

        // entries without an order number, other than the administrator's, carry their own wording
        if ($this->keepsOwnWording((string) $order, $comment, $action)) {
            return $comment;
        }

        return (string) ($messages[$action] ?? '');
    }

    /**
     * An entry without an order, other than the administrator's, carries its own words.
     *
     * @param string $order
     * @param string $comment
     * @param int $action
     * @return bool
     */
    private function keepsOwnWording(string $order, string $comment, int $action): bool
    {
        if ($order !== '') {
            return false;
        }

        if ($comment === '') {
            return false;
        }

        return $action !== 0;
    }
}
