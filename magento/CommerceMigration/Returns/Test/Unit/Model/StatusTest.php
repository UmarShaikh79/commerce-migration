<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Test\Unit\Model;

use CommerceMigration\Returns\Model\Status;
use PHPUnit\Framework\TestCase;

/**
 * The status a return takes from its lines.
 */
class StatusTest extends TestCase
{
    /**
     * @return void
     */
    public function testFollowsTheItemsAsCommerceDoes(): void
    {
        $status = new Status();
        $cases = [
            'pending' => ['pending', 'denied'],
            'authorized' => ['authorized'],
            'partially_authorized' => ['authorized', 'denied'],
            'received' => ['received'],
            'received_on_item' => ['received', 'authorized'],
            'processed_closed' => ['approved', 'denied'],
            'approved_on_item' => ['approved', 'pending'],
            'rejected_on_item' => ['rejected', 'pending'],
            'closed' => ['rejected', 'denied'],
        ];
        foreach ($cases as $expected => $items) {
            self::assertSame($expected, $status->ofReturn($items), implode(' and ', $items));
        }
    }
}
