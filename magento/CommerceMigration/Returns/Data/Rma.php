<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Data;

/**
 * A return.
 */
class Rma
{
    /** @var int */
    public int $id = 0;

    /** @var string */
    public string $incrementId = '';

    /** @var int */
    public int $orderId = 0;

    /** @var string */
    public string $orderIncrementId = '';

    /** @var int */
    public int $storeId = 0;

    /** @var int */
    public int $customerId = 0;

    /** @var string */
    public string $customEmail = '';

    /** @var string */
    public string $status = '';

    /** @var string */
    public string $dateRequested = '';
}
