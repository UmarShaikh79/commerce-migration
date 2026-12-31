<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model;

/**
 * Statuses of returns and of their lines, with Commerce's values.
 */
class Status
{
    public const PENDING = 'pending';
    public const AUTHORIZED = 'authorized';
    public const PARTIALLY_AUTHORIZED = 'partially_authorized';
    public const RECEIVED = 'received';
    public const RECEIVED_ON_ITEM = 'received_on_item';
    public const APPROVED = 'approved';
    public const APPROVED_ON_ITEM = 'approved_on_item';
    public const REJECTED = 'rejected';
    public const REJECTED_ON_ITEM = 'rejected_on_item';
    public const DENIED = 'denied';
    public const CLOSED = 'closed';
    public const PROCESSED = 'processed_closed';

    /** Statuses an administrator may give a line. */
    public const ALL = [
        self::PENDING,
        self::AUTHORIZED,
        self::PARTIALLY_AUTHORIZED,
        self::RECEIVED,
        self::RECEIVED_ON_ITEM,
        self::APPROVED,
        self::APPROVED_ON_ITEM,
        self::REJECTED,
        self::REJECTED_ON_ITEM,
        self::DENIED,
        self::CLOSED,
        self::PROCESSED,
    ];

    public const ITEM = [
        self::PENDING, self::AUTHORIZED, self::RECEIVED, self::APPROVED, self::REJECTED, self::DENIED,
    ];

    /** Line statuses that send the customer an email when a line gets one. */
    public const ANNOUNCED = [self::AUTHORIZED, self::RECEIVED, self::APPROVED, self::REJECTED, self::DENIED];

    private const BITS = [
        self::PENDING => 1,
        self::AUTHORIZED => 2,
        self::DENIED => 4,
        self::RECEIVED => 8,
        self::APPROVED => 16,
        self::REJECTED => 32,
    ];

    /**
     * The status of a return follows from which statuses its lines have.
     *
     * @param string[] $items
     * @return string
     */
    public function ofReturn(array $items): string
    {
        $mask = 0;
        foreach (array_unique($items) as $status) {
            $mask += self::BITS[$status] ?? self::BITS[self::PENDING];
        }

        $exact = [
            0 => self::PENDING, 1 => self::PENDING, 2 => self::AUTHORIZED, 4 => self::CLOSED, 5 => self::PENDING,
            8 => self::RECEIVED, 16 => self::PROCESSED, 20 => self::PROCESSED, 32 => self::CLOSED,
            36 => self::CLOSED, 48 => self::PROCESSED, 52 => self::PROCESSED,
        ];
        if (isset($exact[$mask])) {
            return $exact[$mask];
        }

        if ($mask < 8) {
            return self::PARTIALLY_AUTHORIZED;
        }

        if ($mask <= 15) {
            return self::RECEIVED_ON_ITEM;
        }

        if ($mask <= 31) {
            return self::APPROVED_ON_ITEM;
        }

        if ($mask > 48) {
            return self::APPROVED_ON_ITEM;
        }

        return self::REJECTED_ON_ITEM;
    }

    /**
     * Whether a return can still be worked through.
     *
     * @param string $status
     * @return bool
     */
    public function isOpen(string $status): bool
    {
        return !in_array($status, [self::CLOSED, self::PROCESSED], true);
    }

    /**
     * What a status is called.
     *
     * @param string $status
     * @return string
     */
    public function label(string $status): string
    {
        $labels = [
            self::PENDING => __('Pending'),
            self::AUTHORIZED => __('Authorized'),
            self::PARTIALLY_AUTHORIZED => __('Partially Authorized'),
            self::RECEIVED => __('Return Received'),
            self::RECEIVED_ON_ITEM => __('Return Partially Received'),
            self::APPROVED => __('Approved'),
            self::APPROVED_ON_ITEM => __('Partially Approved'),
            self::REJECTED => __('Rejected'),
            self::REJECTED_ON_ITEM => __('Partially Rejected'),
            self::DENIED => __('Denied'),
            self::CLOSED => __('Closed'),
            self::PROCESSED => __('Processed and Closed'),
        ];

        return (string) ($labels[$status] ?? $status);
    }
}
