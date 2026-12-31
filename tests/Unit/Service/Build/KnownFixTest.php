<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Build;

use CommerceMigration\Data\Build\CompileError;
use CommerceMigration\Service\Build\KnownFix;
use CommerceMigration\Service\Build\MethodRange;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rule for console commands that return no exit code.
 */
class KnownFixTest extends TestCase
{
    private const MESSAGE = 'Declaration of Acme\Run::execute($input, $output) must be compatible with '
        . 'Symfony\Component\Console\Command\Command::execute($input, $output): int';

    private string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/known-' . bin2hex(random_bytes(6));
        mkdir($this->project . '/app/code/Acme', 0700, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->project));
    }

    #[DataProvider('fixable')]
    public function testTheCommandReturnsAnExitCode(string $before, string $after): void
    {
        $answer = $this->fix($before);

        self::assertNotNull($answer);
        self::assertSame($this->classWith($after), $answer[0]);
    }

    public static function fixable(): array
    {
        $head = 'protected function execute($input, $output)';

        return [
            'no return' => [
                "    $head\n    {\n        \$this->go();\n    }",
                "    $head: int\n    {\n        \$this->go();\n\n        return 0;\n    }",
            ],
            'early bare return' => [
                "    $head\n    {\n        if (\$input) {\n            return;\n        }\n    }",
                "    $head: int\n    {\n        if (\$input) {\n            return 0;\n        }\n\n        return 0;\n    }",
            ],
            'wrong type and $this' => [
                "    $head: ?Run\n    {\n        return \$this;\n    }",
                "    $head: int\n    {\n        return 0;\n    }",
            ],
            'own exit codes are kept' => [
                "    $head\n    {\n        return Cli::RETURN_FAILURE;\n    }",
                "    $head: int\n    {\n        return Cli::RETURN_FAILURE;\n    }",
            ],
        ];
    }

    #[DataProvider('unsure')]
    public function testAnythingElseIsLeftToTheModel(string $method): void
    {
        self::assertNull($this->fix($method));
    }

    public static function unsure(): array
    {
        $head = "    protected function execute(\$input, \$output)\n    {\n";

        return [
            'returns a value' => [$head . "        return \$this->count();\n    }"],
            'returns true' => [$head . "        return true;\n    }"],
            'has a closure' => [$head . "        array_map(function (\$a) {\n            return;\n        }, []);\n    }"],
        ];
    }

    private function fix(string $method): ?array
    {
        file_put_contents($this->project . '/app/code/Acme/Run.php', $this->classWith($method));
        $error = (new CompileError())->setMessage(self::MESSAGE)->setFile('app/code/Acme/Run.php')->setLine(4);

        return (new KnownFix(new MethodRange()))->execute($this->project, $error);
    }

    private function classWith(string $method): string
    {
        return "<?php\nclass Run\n{\n" . $method . "\n}\n";
    }
}
