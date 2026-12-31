<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Test\Unit\Service;

use CommerceMigration\AdminLog\Model\ResourceModel\Events;
use CommerceMigration\AdminLog\Service\LogExport;
use Magento\Framework\Filesystem\File\WriteInterface;
use PHPUnit\Framework\TestCase;

class LogExportTest extends TestCase
{
    public function testWritesEveryPageAndDefusesFormulas(): void
    {
        $events = $this->createMock(Events::class);
        $events->method('page')->willReturnOnConsecutiveCalls(
            [['log_id' => 2, 'user' => '=cmd', 'ip' => 2130706433]],
            [['log_id' => 1, 'user' => 'b', 'ip' => 0]],
            []
        );
        $events->method('changesFor')->willReturn([]);
        $text = '';
        $file = $this->createMock(WriteInterface::class);
        $file->method('writeCsv')->willReturnCallback(function (array $line) use (&$text): int {
            $text .= implode(',', $line) . "\n";

            return 1;
        });

        self::assertSame(2, (new LogExport($events))->execute($file));
        self::assertStringContainsString("'=cmd", $text);
        self::assertStringContainsString('127.0.0.1', $text);
    }

    /**
     * @return void
     */
    public function testXmlKeepsTextAsText(): void
    {
        $events = $this->createMock(Events::class);
        $events->method('page')->willReturnOnConsecutiveCalls(
            [['log_id' => 1, 'user' => '<b>&', 'ip' => 0, 'info' => "a\x01b"]],
            []
        );
        $events->method('changesFor')->willReturn([]);
        $text = '';
        $file = $this->createMock(WriteInterface::class);
        $file->method('write')->willReturnCallback(function (string $data) use (&$text): int {
            $text .= $data;

            return 1;
        });

        (new LogExport($events))->executeXml($file);

        $xml = simplexml_load_string($text);
        self::assertSame('<b>&', (string) $xml->event[0]->user);
        self::assertSame('ab', (string) $xml->event[0]->info);
    }
}
