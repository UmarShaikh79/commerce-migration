<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\GraphQl;

use CommerceMigration\Returns\Model\Status;

/**
 * Stored statuses under their GraphQL names.
 */
class StatusName
{
    private const RETURNS = [
        Status::RECEIVED_ON_ITEM => 'PARTIALLY_RECEIVED',
        Status::APPROVED_ON_ITEM => 'PARTIALLY_APPROVED',
        Status::REJECTED_ON_ITEM => 'PARTIALLY_REJECTED',
        Status::PROCESSED => 'PROCESSED_AND_CLOSED',
    ];

    public function ofReturn(string $status): string
    {
        return self::RETURNS[$status] ?? strtoupper($status);
    }
}
