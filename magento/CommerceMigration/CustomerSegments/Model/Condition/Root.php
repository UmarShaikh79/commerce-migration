<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Model\ConditionTypes;

/**
 * The outermost group of a segment.
 */
class Root extends Combine
{
    public const TYPE = ConditionTypes::PREFIX . 'Combine\\Root';

    /**
     * A segment is matched again when the customer signs in or is saved.
     *
     * @return string[]
     */
    protected function getOwnEvents(): array
    {
        return ['customer_login', 'customer_save_commit_after'];
    }
}
