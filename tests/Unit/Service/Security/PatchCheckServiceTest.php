<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Tests\Unit\Service\Security;

use CommerceMigration\Data\Security\PatchResult;
use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Security\PatchCheckService;
use PHPUnit\Framework\TestCase;

class PatchCheckServiceTest extends TestCase
{
    private const FILE = 'vendor/acme/module-shop/File.php';

    /** @var string */
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/security-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/store/vendor/acme/module-shop', 0700, true);
        mkdir($this->root . '/patches', 0700, true);
        file_put_contents($this->root . '/store/composer.json', '{}');
        file_put_contents($this->root . '/store/' . self::FILE, "open\n");
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    public function testReportsAMissingPatchAndChangesNothing(): void
    {
        $this->patch('fix.patch', self::FILE);

        self::assertSame(PatchResult::MISSING, $this->state(false));
        self::assertSame("open\n", file_get_contents($this->root . '/store/' . self::FILE));
    }

    public function testAppliesWhenAskedAndThenSeesItApplied(): void
    {
        $this->patch('fix.patch', self::FILE);

        self::assertSame(PatchResult::APPLIED, $this->state(true));
        self::assertSame("closed\n", file_get_contents($this->root . '/store/' . self::FILE));
        self::assertSame(PatchResult::APPLIED, $this->state(false));
    }

    public function testAPatchForOtherCodeDoesNotFit(): void
    {
        file_put_contents($this->root . '/store/' . self::FILE, "changed by someone\n");
        $this->patch('fix.patch', self::FILE);

        self::assertSame(PatchResult::DOES_NOT_FIT, $this->state(true));
    }

    public function testAPackageTheStoreDoesNotHaveIsSkipped(): void
    {
        $this->patch('fix.patch', 'vendor/acme/module-absent/File.php');

        self::assertSame(PatchResult::NOT_INSTALLED, $this->state(false));
    }

    public function testAnEmptyFolderDoesNotPass(): void
    {
        $this->expectException(PatchException::class);
        $this->state(false);
    }

    public function testAPatchReachingOutsideTheStoreIsRefused(): void
    {
        $this->patch('fix.patch', '../outside.php');

        $this->expectException(PatchException::class);
        $this->state(true);
    }

    public function testAPatchThatBuildsOnAnEarlierOneIsJudgedWithIt(): void
    {
        $this->patch('1.patch', self::FILE);
        $this->patch('2.patch', self::FILE, 'closed', 'locked');

        self::assertSame([PatchResult::MISSING, PatchResult::MISSING], $this->states(false));
        self::assertSame([PatchResult::APPLIED, PatchResult::APPLIED], $this->states(true));
        self::assertSame([PatchResult::APPLIED, PatchResult::APPLIED], $this->states(false));
        self::assertSame("locked\n", file_get_contents($this->root . '/store/' . self::FILE));
    }

    /**
     * @return string[]
     */
    private function states(bool $apply): array
    {
        $results = (new PatchCheckService())->execute($this->root . '/store', $this->root . '/patches', $apply);

        return array_map(static fn (PatchResult $result): string => $result->getState(), $results);
    }

    private function state(bool $apply): string
    {
        $results = (new PatchCheckService())->execute($this->root . '/store', $this->root . '/patches', $apply);

        return $results[0]->getState();
    }

    private function patch(string $name, string $file, string $from = 'open', string $to = 'closed'): void
    {
        $diff = "diff --git a/$file b/$file\n--- a/$file\n+++ b/$file\n@@ -1 +1 @@\n-$from\n+$to\n";
        file_put_contents($this->root . '/patches/' . $name, $diff);
    }
}
