<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Model\Config;
use CommerceMigration\GiftCard\Service\CodeGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Codes follow the settings.
 */
class CodeGeneratorTest extends TestCase
{
    public function testFollowsTheSettings(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('getCodeFormat')->willReturn('num');
        $config->method('getCodeLength')->willReturn(12);
        $config->method('getCodeSplit')->willReturn(4);
        $config->method('getCodePrefix')->willReturn('GC');

        self::assertMatchesRegularExpression('/^GC\d{4}-\d{4}-\d{4}$/', (new CodeGenerator($config))->generate());
    }

    public function testNeverShorterThanEight(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('getCodeLength')->willReturn(2);

        self::assertSame(8, strlen((new CodeGenerator($config))->generate()));
    }
}
