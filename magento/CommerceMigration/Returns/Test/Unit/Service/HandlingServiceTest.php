<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Test\Unit\Service;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Data\RmaItem;
use CommerceMigration\Returns\Exception\ReturnException;
use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Model\Status;
use CommerceMigration\Returns\Service\HandlingService;
use CommerceMigration\Returns\Service\Mailer;
use PHPUnit\Framework\TestCase;

class HandlingServiceTest extends TestCase
{
    /**
     * Approved units are counted on the order line.
     *
     * @return void
     */
    public function testApprovalCountsReturnedUnits(): void
    {
        $returns = $this->returns();
        $returns->expects(self::once())->method('addReturnedToOrder')->with(9, 1.0);

        $rma = $this->service($returns)->update(3, [5 => ['status' => 'approved', 'qty_authorized' => '2',
            'qty_returned' => '2', 'qty_approved' => '1']]);

        self::assertSame('processed_closed', $rma->status);
    }

    /**
     * No stage can hold more than the one before.
     *
     * @return void
     */
    public function testQuantitiesOnlyShrink(): void
    {
        $this->expectException(ReturnException::class);
        $this->service($this->returns())->update(3, [5 => ['status' => 'received', 'qty_authorized' => '1',
            'qty_returned' => '2']]);
    }

    /**
     * A new stage needs its quantity.
     *
     * @return void
     */
    public function testNewStageNeedsQuantity(): void
    {
        $this->expectException(ReturnException::class);
        $this->service($this->returns())->update(3, [5 => ['status' => 'authorized']]);
    }

    /**
     * One pending return with one line of two.
     *
     * @return Returns|\PHPUnit\Framework\MockObject\MockObject
     */
    private function returns()
    {
        $rma = new Rma();
        $rma->id = 3;
        $rma->status = 'pending';
        $item = new RmaItem();
        $item->id = 5;
        $item->orderItemId = 9;
        $item->qtyRequested = 2.0;
        $item->status = 'pending';
        $returns = $this->createMock(Returns::class);
        $returns->method('transaction')->willReturnCallback(static function (callable $work) {
            $work();
        });
        $returns->method('find')->willReturn($rma);
        $returns->method('items')->willReturn([$item]);

        return $returns;
    }

    /**
     * @param Returns $returns
     * @return HandlingService
     */
    private function service($returns): HandlingService
    {
        return new HandlingService(
            $returns,
            new Status(),
            $this->createMock(Mailer::class),
            $this->createMock(Config::class)
        );
    }
}
