<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Patch;

use CommerceMigration\Data\Rule;
use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Service\Patch\PathGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PathGuardTest extends TestCase
{
    /** @var string */
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/cm-guard-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/app/code/Acme', 0700, true);
        mkdir($this->root . '/app/etc', 0700, true);
        file_put_contents($this->root . '/app/code/Acme/A.php', '<?php');
        file_put_contents($this->root . '/app/etc/env.php', '<?php');
        symlink($this->root . '/app/etc/env.php', $this->root . '/app/code/Acme/Link.php');
    }

    protected function tearDown(): void
    {
        unlink($this->root . '/app/code/Acme/Link.php');
        unlink($this->root . '/app/code/Acme/A.php');
        unlink($this->root . '/app/etc/env.php');
        foreach (['/app/code/Acme', '/app/code', '/app/etc', '/app', ''] as $folder) {
            rmdir($this->root . $folder);
        }
    }

    public function testResolvesAllowedFile(): void
    {
        $guard = new PathGuard();
        $path = $guard->resolve($this->root, 'app/code/Acme/A.php', $this->rule());

        $this->assertStringEndsWith('/app/code/Acme/A.php', $path);
    }

    #[DataProvider('blockedPaths')]
    public function testBlocksPath(string $path): void
    {
        $guard = new PathGuard();
        $this->expectException(BoundaryException::class);

        $guard->resolve($this->root, $path, $this->rule());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function blockedPaths(): array
    {
        return [
            'outside the pattern' => ['app/etc/env.php'],
            'traversal' => ['app/code/../etc/env.php'],
            'link to a secret' => ['app/code/Acme/Link.php'],
            'missing file' => ['app/code/Acme/Missing.php'],
            'absolute' => ['/etc/passwd'],
        ];
    }

    private function rule(): Rule
    {
        $rule = new Rule();
        $rule->setAllowedPaths(['app/code/**/*.php']);

        return $rule;
    }
}
