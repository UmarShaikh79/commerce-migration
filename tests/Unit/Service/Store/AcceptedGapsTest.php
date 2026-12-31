<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Store;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\Service\Store\AcceptedGaps;
use PHPUnit\Framework\TestCase;

class AcceptedGapsTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/gaps-test-' . bin2hex(random_bytes(4));
        mkdir($this->folder, 0700);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->folder));
    }

    public function testOnlyWhatIsNamedIsAccepted(): void
    {
        $gaps = new AcceptedGaps();
        $file = $this->file("accepted: [{by: A, reason: retired, extensions: [acme/old], classes: [Acme\\Block]}]");
        $results = [
            $this->check(AcceptedGaps::EXTENSIONS, ['acme/old is not in the project', 'b/new is not in the project']),
            $this->check(AcceptedGaps::CLASSES, ['Acme\\Block does not exist']),
            $this->check('Rows kept', ['acme/old lost rows']),
        ];

        $results = $gaps->apply($results, $gaps->load($file));

        self::assertSame(['b/new is not in the project'], $results[0]->getFailures());
        self::assertSame(['acme/old is not in the project; accepted by A: retired'], $results[0]->getAccepted());
        self::assertSame([], $results[1]->getFailures());
        self::assertSame(['acme/old lost rows'], $results[2]->getFailures());
    }

    public function testTheTemplateIsRefusedUntilSomeoneSignsIt(): void
    {
        $gaps = new AcceptedGaps();
        $results = [$this->check(AcceptedGaps::EXTENSIONS, ['acme/old is not in the project'])];
        $template = $gaps->writeTemplate($results, $this->folder . '/out');

        $this->expectException(VerifyException::class);
        $this->expectExceptionMessage('(by)');
        $gaps->load($template);
    }

    public function testNothingIsWrittenWhenNothingIsMissing(): void
    {
        $results = [$this->check(AcceptedGaps::EXTENSIONS, [])];

        self::assertSame('', (new AcceptedGaps())->writeTemplate($results, $this->folder));
    }

    private function file(string $content): string
    {
        file_put_contents($this->folder . '/accept.yaml', $content);

        return $this->folder . '/accept.yaml';
    }

    private function check(string $name, array $failures): CheckResult
    {
        $result = new CheckResult();

        return $result->setName($name)->setSummary('made up')->setFailures($failures);
    }
}
