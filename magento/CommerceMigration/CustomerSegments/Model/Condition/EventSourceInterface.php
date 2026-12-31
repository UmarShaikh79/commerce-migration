<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

/**
 * A condition whose answer changes after certain events.
 */
interface EventSourceInterface
{
    /**
     * Events after which the answer may have changed.
     *
     * @return string[]
     */
    public function getEvents(): array;
}
