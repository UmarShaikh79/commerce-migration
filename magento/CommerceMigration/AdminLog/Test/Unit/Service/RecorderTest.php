<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Test\Unit\Service;

use CommerceMigration\AdminLog\Model\ResourceModel\Events;
use CommerceMigration\AdminLog\Service\Recorder;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * A log that cannot be written must not break the action.
 */
class RecorderTest extends TestCase
{
    /**
     * @return void
     */
    public function testFailureIsSwallowedAndReported(): void
    {
        $events = $this->createMock(Events::class);
        $events->method('insert')->willThrowException(new \RuntimeException('full'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');
        $recorder = new Recorder(
            $events,
            $this->createMock(RemoteAddress::class),
            $this->createMock(ScopeConfigInterface::class),
            $logger,
            new \CommerceMigration\AdminLog\Model\Groups()
        );

        $recorder->record('a', 'save', 'a_b_save', true, 'someone', 1);
    }

    /**
     * @return void
     */
    public function testASwitchedOffPartIsNotLogged(): void
    {
        $events = $this->createMock(Events::class);
        $events->expects($this->never())->method('insert');
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn('{"customer":0}');
        $recorder = new Recorder(
            $events,
            $this->createStub(RemoteAddress::class),
            $config,
            $this->createStub(LoggerInterface::class),
            new \CommerceMigration\AdminLog\Model\Groups()
        );

        self::assertNull($recorder->record('customer', 'save', 'customer_index_save', true, 'someone', 1));
    }
}
