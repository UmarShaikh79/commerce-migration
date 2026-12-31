<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Code;

use CommerceMigration\Data\ModelReply;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Code\CodeFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * A made-up project with a file that is not UTF-8 and has two places, of which the model can do one or both.
 */
final class PatchProposalServiceTest extends TestCase
{
    private const TOOL_DIR = __DIR__ . '/../../../..';
    private const FIXTURE = self::TOOL_DIR . '/tests/fixtures/assess/project';
    private const FILE = 'app/code/Acme/Keys/Model/Query.php';
    private const PATCH = 'app_code_Acme_Keys_Model_Query.php.patch';

    private string $work;

    protected function setUp(): void
    {
        $this->work = sys_get_temp_dir() . '/patch-test-' . bin2hex(random_bytes(4));
        mkdir($this->work, 0700);
        exec('cp -R ' . escapeshellarg(self::FIXTURE) . ' ' . escapeshellarg($this->work . '/project'));
        file_put_contents($this->work . '/project/' . self::FILE, $this->source());
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->work));
    }

    public function testAFileThatIsNotUtf8IsChangedAndKeepsItsBytes(): void
    {
        $this->migrate(2);

        $patch = (string) file_get_contents($this->work . '/output/patches/' . self::PATCH);
        self::assertStringContainsString("// caf\xE9", $patch);
        self::assertStringContainsString("caf\xE9 */'", $patch);
        self::assertDirectoryDoesNotExist($this->work . '/output/patches-held');
    }

    public function testAFileWithAnOpenPlaceIsKeptApart(): void
    {
        $this->migrate(1);

        self::assertFileDoesNotExist($this->work . '/output/patches/' . self::PATCH);
        self::assertFileExists($this->work . '/output/patches-held/' . self::PATCH);
    }

    private function source(): string
    {
        return "<?php\nclass Query\n{\n    // caf\xE9\n    public function apply(\$select, \$id)\n    {\n"
            . "        \$select->where('e.row_id = ? /* caf\xE9 */', \$id);\n        \$id++;\n"
            . "        \$select->where('f.row_id = ?', \$id);\n    }\n}\n";
    }

    private function migrate(int $limit): void
    {
        $factory = new CodeFactory();
        $tester = new CommandTester($factory->createCommand(self::TOOL_DIR, $this->model()));
        $tester->execute([
            'project' => $this->work . '/project',
            '--patches' => true, '--no-memory' => true,
            '--limit' => (string) $limit,
            '--output' => $this->work . '/output',
        ]);
    }

    /**
     * Puts the link field in place of the column of the marked line.
     */
    private function model(): ModelClientInterface
    {
        $model = $this->createStub(ModelClientInterface::class);
        $model->method('complete')->willReturnCallback(function (string $name, string $system, string $user): ModelReply {
            $target = rtrim(substr($user, strrpos($user, "MARKED LINES")), "\n");
            $line = substr($target, strpos($target, "\n") + 1);
            $link = "' . \$this->getMigrationLinkField(ProductInterface::class) . '";
            $code = str_replace('row_id', $link, $line);
            $reply = new ModelReply();
            $reply->setContent(json_encode(['status' => 'patch', 'reason' => 'made up', 'new_code' => $code]));

            return $reply;
        });

        return $model;
    }
}
