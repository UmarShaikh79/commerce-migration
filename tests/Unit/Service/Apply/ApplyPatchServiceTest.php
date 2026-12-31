<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Apply;

use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Apply\ApplyPatchService;
use CommerceMigration\Service\Apply\ProcessRunner;
use PHPUnit\Framework\TestCase;

/**
 * Patches land on a new branch; the branch you were on stays as it was.
 */
class ApplyPatchServiceTest extends TestCase
{
    private string $project;

    private string $patches;

    protected function setUp(): void
    {
        $root = sys_get_temp_dir() . '/apply-' . bin2hex(random_bytes(6));
        $this->project = $root . '/project';
        $this->patches = $root . '/patches';
        mkdir($this->project, 0700, true);
        mkdir($this->patches, 0700);
        file_put_contents($this->project . '/a.php', "<?php\n\$a = 1;\n");
        $this->git('init -q -b main');
        $this->git('config user.email test@example.test');
        $this->git('config user.name Test');
        $this->git('add a.php');
        $this->git('commit -q -m start');
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg(dirname($this->project)));
    }

    public function testAppliesOnANewBranchOnly(): void
    {
        $this->patch('good', '$a = 2;');

        self::assertTrue($this->apply('migration/one'));
        self::assertStringContainsString('$a = 1;', (string) file_get_contents($this->project . '/a.php'));
        self::assertStringContainsString('$a = 2;', $this->git('show migration/one:a.php'));
    }

    public function testAPatchThatBreaksTheFileIsNotCommitted(): void
    {
        $this->patch('broken', '$a = (;');

        self::assertFalse($this->apply('migration/two'));
        self::assertStringContainsString('$a = 1;', $this->git('show migration/two:a.php'));
    }

    public function testUncommittedWorkStopsIt(): void
    {
        $this->patch('good', '$a = 2;');
        file_put_contents($this->project . '/a.php', "<?php\n\$a = 3;\n");

        $this->expectException(PatchException::class);
        $this->apply('migration/three');
    }

    private function apply(string $branch): bool
    {
        $service = new ApplyPatchService(new ProcessRunner(), PHP_BINARY);

        return $service->execute($this->project, $this->patches, [], $branch, false, fn () => null);
    }

    private function patch(string $name, string $line): void
    {
        $diff = "diff --git a/a.php b/a.php\n--- a/a.php\n+++ b/a.php\n@@ -1,2 +1,2 @@\n <?php\n-\$a = 1;\n+$line\n";
        file_put_contents($this->patches . '/' . $name . '.patch', $diff);
    }

    private function git(string $arguments): string
    {
        exec('git -C ' . escapeshellarg($this->project) . ' ' . $arguments . ' 2>&1', $output, $code);
        self::assertSame(0, $code, implode("\n", $output));

        return implode("\n", $output);
    }
}
