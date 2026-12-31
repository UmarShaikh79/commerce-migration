<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service;

use CommerceMigration\Exception\AssessException;
use CommerceMigration\Service\OutputGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Nothing may be written inside the project.
 */
final class OutputGuardTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . '/guard-' . bin2hex(random_bytes(4));
        mkdir($this->base . '/project', 0700, true);
        symlink($this->base . '/project', $this->base . '/link');
        symlink($this->base . '/project/gone', $this->base . '/broken');
    }

    protected function tearDown(): void
    {
        unlink($this->base . '/link');
        unlink($this->base . '/broken');
        rmdir($this->base . '/project');
        rmdir($this->base);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function sneaky(): array
    {
        return [
            'inside' => ['/project/run'],
            'the project itself' => ['/project'],
            'missing folder and dots' => ['/missing/../project/run'],
            'through a link' => ['/link/run'],
            'through a broken link' => ['/broken/run'],
        ];
    }

    #[DataProvider('sneaky')]
    public function testRefused(string $path): void
    {
        $guard = new OutputGuard();

        $this->expectException(AssessException::class);
        $guard->prepare($this->base . '/project', $this->base . $path);
    }
}
