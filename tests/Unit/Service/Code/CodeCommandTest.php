<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Code;

use CommerceMigration\Data\ModelReply;
use CommerceMigration\Exception\ModelException;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Code\CodeFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Runs the code command on the made-up project with a stand-in for the model.
 */
final class CodeCommandTest extends TestCase
{
    private const TOOL_DIR = __DIR__ . '/../../../..';
    private const PROJECT = self::TOOL_DIR . '/tests/fixtures/assess/project';
    private const QUERY = 'app/code/Acme/Keys/Model/Query.php';

    private static string $outputDir;

    private static string $queryBefore;

    public static function setUpBeforeClass(): void
    {
        self::$outputDir = sys_get_temp_dir() . '/code-test-' . bin2hex(random_bytes(4));
        self::$queryBefore = (string) file_get_contents(self::PROJECT . '/' . self::QUERY);
    }

    public static function tearDownAfterClass(): void
    {
        foreach (glob(self::$outputDir . '/patches/*') ?: [] as $patch) {
            unlink($patch);
        }

        foreach (glob(self::$outputDir . '/*') ?: [] as $path) {
            is_dir($path) ? rmdir($path) : unlink($path);
        }

        rmdir(self::$outputDir);
    }

    public function testProposalsAreWrittenAndTheProjectIsUntouched(): void
    {
        $factory = new CodeFactory();
        $command = $factory->createCommand(self::TOOL_DIR, $this->model());
        $tester = new CommandTester($command);
        $status = $tester->execute([
            'project' => self::PROJECT,
            '--patches' => true,
            '--no-memory' => true,
            '--output' => self::$outputDir,
        ]);

        self::assertSame(0, $status);
        self::assertSame(self::$queryBefore, file_get_contents(self::PROJECT . '/' . self::QUERY));
        $this->assertComposer();
        $this->assertPatches();
        $this->assertOldPatches();
    }

    private function assertOldPatches(): void
    {
        $composer = json_decode((string) file_get_contents(self::$outputDir . '/composer.proposed.json'), true);
        $report = (string) file_get_contents(self::$outputDir . '/code-report.md');

        self::assertSame('patches/a.patch', $composer['extra']['patches']['acme/plain-extension']['Fix a thing']);
        self::assertTrue($composer['extra']['composer-exit-on-patch-failure']);
        self::assertStringContainsString('commerce.patch: dropped', $report);
    }

    private function assertComposer(): void
    {
        $json = (string) file_get_contents(self::$outputDir . '/composer.proposed.json');
        $composer = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('2.4.9', $composer['require']['magento/product-community-edition']);
        self::assertSame('^1.0', $composer['require']['acme/plain-extension']);
        self::assertArrayNotHasKey('magento/product-enterprise-edition', $composer['require']);
        self::assertArrayNotHasKey('magento/extension-b2b', $composer['require']);
        self::assertArrayNotHasKey('acme/needs-company', $composer['require']);
        self::assertArrayNotHasKey('php', $composer['require']);
        self::assertContains(['type' => 'composer', 'url' => 'https://repo.example.test/'], $composer['repositories']);
    }

    private function assertPatches(): void
    {
        $patch = (string) file_get_contents(self::$outputDir . '/patches/app_code_Acme_Keys_Model_Query.php.patch');

        self::assertStringContainsString('--- a/' . self::QUERY, $patch);
        self::assertStringContainsString("\$this->getMigrationLinkField(", $patch);
        self::assertStringContainsString('+    private function getMigrationLinkField(string $entityType): string', $patch);
        self::assertStringContainsString('MetadataPool $migrationMetadataPool', $patch);

        $report = (string) file_get_contents(self::$outputDir . '/code-report.md');
        self::assertStringContainsString('for_a_person app/code/Acme/Keys/Setup/Patch/Data/Fill.php:6-6', $report);
    }

    /**
     * Changes the query and declines everything else.
     */
    private function model(): ModelClientInterface
    {
        $model = $this->createStub(ModelClientInterface::class);
        $model->method('complete')->willReturnCallback(function (string $name, string $system, string $user): ModelReply {
            $status = str_contains($user, 'Model/Query.php') ? 'patch' : 'cannot_do';
            $line = "        \$select->where('e.' . \$this->getMigrationLinkField(ProductInterface::class) . ' = ?', \$id);";
            $code = $status === 'patch' ? $line : '';
            $reply = new ModelReply();
            $reply->setContent(json_encode(['status' => $status, 'reason' => 'made up', 'new_code' => $code]));

            return $reply;
        });

        return $model;
    }

    public function testAModelThatStopsAnsweringStillGivesAReport(): void
    {
        $model = $this->createStub(ModelClientInterface::class);
        $model->method('complete')->willThrowException(new ModelException('timed out'));
        $factory = new CodeFactory();
        $tester = new CommandTester($factory->createCommand(self::TOOL_DIR, $model));
        $status = $tester->execute([
            'project' => self::PROJECT,
            '--patches' => true,
            '--no-memory' => true,
            '--output' => self::$outputDir,
        ]);

        self::assertSame(0, $status);
        self::assertStringContainsString('did not answer: timed out', file_get_contents(self::$outputDir . '/code-report.md'));
        self::assertStringContainsString('partner/bundled: was installed by', file_get_contents(self::$outputDir . '/code-report.md'));
    }

    public function testPlacesBeyondTheLimitAreStillListed(): void
    {
        $model = $this->createMock(ModelClientInterface::class);
        $model->expects($this->never())->method('complete');
        $factory = new CodeFactory();
        $tester = new CommandTester($factory->createCommand(self::TOOL_DIR, $model));
        $tester->execute([
            'project' => self::PROJECT,
            '--patches' => true,
            '--no-memory' => true,
            '--limit' => '0',
            '--output' => self::$outputDir,
        ]);

        self::assertStringContainsString('the --limit was reached', file_get_contents(self::$outputDir . '/code-report.md'));
    }
}
