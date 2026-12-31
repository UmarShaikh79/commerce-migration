<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model;

/**
 * The statuses of a quote, their labels and what each side may do.
 */
class Status
{
    public const CREATED = 'created';
    public const PROCESSING_BY_CUSTOMER = 'processing_by_customer';
    public const PROCESSING_BY_ADMIN = 'processing_by_admin';
    public const RETURNED = 'submitted_by_customer';
    public const OFFERED = 'submitted_by_admin';
    public const ORDERED = 'ordered';
    public const EXPIRED = 'expired';
    public const DECLINED = 'declined';
    public const CLOSED = 'closed';

    public const SEND = 'send';
    public const CLOSE = 'close';
    public const DELETE = 'delete';
    public const CHECKOUT = 'checkout';
    public const DECLINE = 'decline';

    public const BY_STORE = 2;
    public const BY_BUYER = 3;

    public const ALL = [
        self::CREATED, self::PROCESSING_BY_CUSTOMER, self::PROCESSING_BY_ADMIN, self::RETURNED, self::OFFERED,
        self::ORDERED, self::EXPIRED, self::DECLINED, self::CLOSED,
    ];

    /**
     * The label the buyer or the store reads.
     *
     * @param string $status
     * @param bool $seller
     * @return string
     */
    public function label(string $status, bool $seller): string
    {
        $labels = [
            self::CREATED => ['Submitted', 'New'],
            self::PROCESSING_BY_CUSTOMER => ['Open', 'Client reviewed'],
            self::PROCESSING_BY_ADMIN => ['Pending', 'Open'],
            self::RETURNED => ['Submitted', 'Updated'],
            self::OFFERED => ['Updated', 'Submitted'],
            self::ORDERED => ['Ordered', 'Ordered'],
            self::EXPIRED => ['Expired', 'Expired'],
            self::DECLINED => ['Declined', 'Declined'],
            self::CLOSED => ['Closed', 'Closed'],
        ];

        return (string) __($labels[$status][(int) $seller] ?? $status);
    }

    /**
     * Whether the buyer may do this to a quote in this status.
     *
     * @param string $action
     * @param string $status
     * @return bool
     */
    public function buyerMay(string $action, string $status): bool
    {
        $allowed = [
            self::SEND => [
                self::CREATED, self::PROCESSING_BY_CUSTOMER, self::OFFERED, self::EXPIRED, self::DECLINED,
            ],
            self::CLOSE => [
                self::CREATED, self::PROCESSING_BY_ADMIN, self::RETURNED, self::OFFERED,
            ],
            self::DELETE => [
                self::PROCESSING_BY_CUSTOMER, self::OFFERED, self::EXPIRED, self::DECLINED, self::CLOSED,
            ],
            self::CHECKOUT => [self::OFFERED, self::EXPIRED, self::DECLINED],
        ];

        return in_array($status, $allowed[$action] ?? [], true);
    }

    /**
     * Whether the store may do this to a quote in this status.
     *
     * @param string $action
     * @param string $status
     * @return bool
     */
    public function sellerMay(string $action, string $status): bool
    {
        $allowed = [
            self::SEND => [self::CREATED, self::PROCESSING_BY_ADMIN, self::RETURNED],
            self::DECLINE => [self::CREATED, self::PROCESSING_BY_ADMIN, self::RETURNED],
        ];

        return in_array($status, $allowed[$action] ?? [], true);
    }
}
