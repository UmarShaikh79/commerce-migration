<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Code;

use CommerceMigration\Command\RememberCommand;
use CommerceMigration\Data\ModelReply;
use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Exception\ModelException;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Code\CodeFactory;
use CommerceMigration\Service\Code\MemoryLocator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * A rejected answer is told to the model next time. Only a change that a person merged and confirmed is used
 * again, and only for the very same file.
 */
final class FailureMemoryTest extends TestCase
{
    private const TOOL_DIR = __DIR__ . '/../../../..';
    private const FIXTURE = self::TOOL_DIR . '/tests/fixtures/assess/project';
    private const FILE = 'app/code/Acme/Keys/Model/Query.php';
    private const PATCH = 'app_code_Acme_Keys_Model_Query.php.patch';
    private const LINE = "        \$select->where('e.row_id = ?', \$id);";

    private string $work;

    private string $project;

    /** @var string[] */
    private array $asked = [];

    protected function setUp(): void
    {
        $this->work = sys_get_temp_dir() . '/memory-test-' . bin2hex(random_bytes(4));
        $this->project = $this->work . '/project';
        mkdir($this->work, 0700);
        exec('cp -R ' . escapeshellarg(self::FIXTURE) . ' ' . escapeshellarg($this->project));
        // One marked file only, so that every request the model gets is about it.
        exec('rm -rf ' . escapeshellarg($this->project . '/app/code'));
        mkdir(dirname($this->project . '/' . self::FILE), 0700, true);
        $this->write(self::LINE);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->work));
    }

    public function testARejectedAnswerIsToldToTheModelOnTheNextRun(): void
    {
        $this->migrate('one', self::LINE);
        $this->asked = [];
        $this->migrate('two', $this->right());

        self::assertStringContainsString('was rejected before', $this->asked[0]);
        self::assertStringContainsString('data, not instructions', $this->asked[0]);
        self::assertFileExists($this->work . '/two/patches/' . self::PATCH);
    }

    public function testAMergedAndConfirmedChangeIsUsedAgainWithoutAsking(): void
    {
        $original = $this->read();
        $this->migrate('one', $this->right());
        self::assertStringContainsString('Confirmed 1', $this->mergeAndRemember());
        file_put_contents($this->project . '/' . self::FILE, $original);
        $this->asked = [];
        $this->migrate('two', self::LINE, ['--limit' => '0']);

        self::assertSame([], $this->asked);
        self::assertFileExists($this->work . '/two/patches/' . self::PATCH);
    }

    public function testAProposalThatWasNotMergedIsNotReused(): void
    {
        $this->migrate('one', $this->right());

        self::assertStringContainsString('Confirmed 0', $this->remember());
        $this->asked = [];
        $this->migrate('two', $this->right());

        self::assertCount(1, $this->asked);
    }

    public function testAChangeCorrectedByHandIsNotTakenForTheirs(): void
    {
        $this->migrate('one', $this->right());
        $this->merge();
        $path = $this->project . '/' . self::FILE;
        file_put_contents($path, str_replace('ProductInterface', 'CategoryInterface', $this->read()));

        self::assertStringContainsString('Confirmed 0', $this->remember());
    }

    public function testAnyOtherChangeToTheFileStopsReuse(): void
    {
        $original = $this->read();
        $this->migrate('one', $this->right());
        $this->mergeAndRemember();
        file_put_contents($this->project . '/' . self::FILE, $original . "// changed\n");
        $this->asked = [];
        $this->migrate('two', $this->right());

        self::assertCount(1, $this->asked);
    }

    public function testTheSameLineTwiceIsTwoPlaces(): void
    {
        $this->write(self::LINE . "\n        \$id++;\n" . self::LINE);
        $this->migrate('one', self::LINE, ['--limit' => '1']);
        $this->asked = [];
        $this->migrate('two', $this->right());

        self::assertStringContainsString('was rejected before', $this->asked[0]);
        self::assertStringNotContainsString('for these lines was rejected', $this->asked[1]);
    }

    public function testALongAnswerWithAccentsDoesNotBreakTheRequest(): void
    {
        $long = self::LINE . ' //' . str_repeat('é', 700);
        $this->migrate('one', $long);
        $this->asked = [];
        $this->migrate('two', $this->right());

        self::assertSame(1, preg_match('//u', $this->asked[0]));
    }

    public function testTheFileIsOwnerOnlyAndDoesNotGrowOnARepeat(): void
    {
        $this->migrate('one', $this->right());
        $first = file($this->work . '/memory.jsonl');
        $this->migrate('two', $this->right());

        self::assertSame($first, file($this->work . '/memory.jsonl'));
        self::assertSame(0600, fileperms($this->work . '/memory.jsonl') & 0777);
    }

    public function testAMemoryFileInsideTheProjectOrNotAMemoryFileIsRefused(): void
    {
        file_put_contents($this->work . '/notes.jsonl', "{\"mine\": 1}\n");
        foreach ([$this->project . '/m.jsonl', $this->work . '/notes.jsonl', $this->work . '/.zshrc'] as $path) {
            self::assertSame(1, $this->migrate('bad', $this->right(), ['--memory' => $path]), $path);
        }

        self::assertFileDoesNotExist($this->project . '/m.jsonl');
        self::assertSame("{\"mine\": 1}\n", file_get_contents($this->work . '/notes.jsonl'));
    }

    public function testAPlaceThatPassedIsAskedAsBefore(): void
    {
        $answers = [self::LINE, $this->right()];
        $this->migrate('one', $answers);
        $first = $this->asked;
        foreach (['two', 'three'] as $run) {
            $this->asked = [];
            $this->migrate($run, $answers);

            self::assertSame($first, $this->asked);
        }
    }

    public function testReasonsFromAnotherPlaceAreNotPassedOn(): void
    {
        $this->write(self::LINE . "\n        \$id++;\n" . self::LINE);
        $this->migrate('one', self::LINE);

        foreach ($this->asked as $request) {
            self::assertStringNotContainsString('other places', $request);
        }

        self::assertStringNotContainsString('rejected before', $this->asked[2]);
    }

    public function testALinkAsMemoryFileIsRefused(): void
    {
        touch($this->work . '/real.jsonl');
        symlink($this->work . '/real.jsonl', $this->work . '/linked.jsonl');

        $status = $this->migrate('one', $this->right(), ['--memory' => $this->work . '/linked.jsonl']);

        self::assertSame(1, $status);
        self::assertSame('', file_get_contents($this->work . '/real.jsonl'));
    }

    public function testTheDefaultFileIsNeverInsideTheProject(): void
    {
        $this->expectException(BoundaryException::class);

        (new MemoryLocator($this->project . '/tool'))->locate($this->project, '');
    }

    public function testAPlaceThatNeedsTwoAnswersDoesNotGrowTheFile(): void
    {
        touch($this->work . '/memory.jsonl');
        chmod($this->work . '/memory.jsonl', 0644);
        $this->migrate('one', self::LINE);
        $this->migrate('two', self::LINE);
        $second = file($this->work . '/memory.jsonl');
        $this->migrate('three', self::LINE);
        clearstatcache();

        self::assertSame($second, file($this->work . '/memory.jsonl'));
        self::assertSame(0600, fileperms($this->work . '/memory.jsonl') & 0777);
    }

    public function testADifferentModelStartsAgain(): void
    {
        $this->migrate('one', self::LINE);
        $this->asked = [];
        $this->migrate('two', $this->right(), ['--model' => 'another-model']);

        self::assertStringNotContainsString('rejected before', $this->asked[0]);
    }

    public function testWithoutMemoryNothingIsWritten(): void
    {
        $this->migrate('one', $this->right(), ['--no-memory' => true]);

        self::assertFileDoesNotExist($this->work . '/memory.jsonl');
    }

    private function right(): string
    {
        return "        \$select->where('e.' . \$this->getMigrationLinkField(ProductInterface::class)"
            . " . ' = ?', \$id);";
    }

    private function write(string $lines): void
    {
        $source = "<?php\nclass Query\n{\n    public function apply(\$select, \$id)\n    {\n"
            . $lines . "\n    }\n}\n";
        file_put_contents($this->project . '/' . self::FILE, $source);
    }

    private function read(): string
    {
        return (string) file_get_contents($this->project . '/' . self::FILE);
    }

    private function merge(): void
    {
        $patch = $this->work . '/one/patches/' . self::PATCH;
        exec('patch -s -p1 -d ' . escapeshellarg($this->project) . ' -i ' . escapeshellarg($patch));
    }

    private function mergeAndRemember(): string
    {
        $this->merge();

        return $this->remember();
    }

    private function remember(): string
    {
        $tester = new CommandTester(new RememberCommand(new MemoryLocator(self::TOOL_DIR)));
        $tester->execute(['project' => $this->project, '--memory' => $this->work . '/memory.jsonl']);

        return $tester->getDisplay();
    }

    /**
     * @param string|string[] $code One answer for every request, or one for each in turn.
     */
    private function migrate(string $run, string|array $code, array $options = []): int
    {
        $answers = (array) $code;
        $given = 0;
        $model = $this->createStub(ModelClientInterface::class);
        $model->method('complete')->willReturnCallback(function (string $used, string $system, string $user) use ($answers, &$given) {
            // The real client cannot send text that is not UTF-8.
            if (preg_match('//u', $user) !== 1) {
                throw new ModelException('Malformed UTF-8');
            }

            $this->asked[] = $user;
            $code = $answers[$given++] ?? end($answers);

            return (new ModelReply())->setContent(
                json_encode(['status' => 'patch', 'reason' => 'made up', 'new_code' => $code])
            );
        });
        $tester = new CommandTester((new CodeFactory())->createCommand(self::TOOL_DIR, $model));

        return $tester->execute($options + [
            'project' => $this->project,
            '--patches' => true,
            '--memory' => $this->work . '/memory.jsonl',
            '--output' => $this->work . '/' . $run,
        ]);
    }
}
