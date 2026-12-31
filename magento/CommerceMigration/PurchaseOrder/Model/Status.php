<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Model;

/**
 * The statuses of a purchase order, as Commerce stores them.
 */
class Status
{
    public const PENDING = 'pending';
    public const APPROVAL_REQUIRED = 'approval_required';
    public const APPROVED = 'approved';
    public const PAYMENT_DUE = 'approved_pending_payment';
    public const IN_PROGRESS = 'order_in_progress';
    public const PLACED = 'order_placed';
    public const FAILED = 'order_failed';
    public const REJECTED = 'rejected';
    public const CANCELED = 'canceled';

    /** The buyer can still turn an order with one of these into a sales order. */
    public const PLACEABLE = [self::APPROVED, self::PAYMENT_DUE, self::IN_PROGRESS, self::FAILED];
}
