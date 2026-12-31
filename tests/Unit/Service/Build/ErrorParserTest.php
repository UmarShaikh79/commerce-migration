<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Build;

use CommerceMigration\Service\Build\ErrorParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The forms in which bin/magento says where it stopped.
 */
class ErrorParserTest extends TestCase
{
    #[DataProvider('printed')]
    public function testTheFileAndLineAreRead(string $start): void
    {
        $output = $start . ': Something is wrong in ' . __FILE__ . ' on line 12';

        $error = (new ErrorParser())->execute($output, __DIR__);

        self::assertSame(basename(__FILE__), $error->getFile());
        self::assertSame(12, $error->getLine());
        self::assertSame('Something is wrong', $error->getMessage());
    }

    public static function printed(): array
    {
        return [['PHP Fatal error'], ['Parse error'], ['Deprecated Functionality'], ['Warning']];
    }
}
