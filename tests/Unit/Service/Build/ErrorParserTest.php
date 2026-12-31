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

    public function testAClassThatDoesNotLoadWhileCompileReadsItIsRead(): void
    {
        $project = dirname(__DIR__, 4);
        $output = "There is an error in $project/src/Service/Build/ErrorParser.php at line: 12\n"
            . 'Class "Gone" not found#0 somewhere';

        $error = (new ErrorParser())->execute($output, $project);

        self::assertSame('src/Service/Build/ErrorParser.php', $error->getFile());
        self::assertSame(12, $error->getLine());
        self::assertSame('Class "Gone" not found', $error->getMessage());
    }

    public function testTheClassThatCouldNotBeGeneratedIsNamed(): void
    {
        $output = 'Class Acme\Shop\Add\Interceptor generation error: the directory is read-only' . str_repeat("\nmore", 200);

        $error = (new ErrorParser())->execute($output, __DIR__);

        self::assertSame('Class Acme\Shop\Add\Interceptor generation error', $error->getMessage());
    }
}
