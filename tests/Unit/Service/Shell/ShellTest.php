<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Tests\Unit\Service\Shell;

use CommerceMigration\Data\ModelReply;
use CommerceMigration\Exception\ModelException;
use CommerceMigration\Exception\QuitException;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Guide\GuideStore;
use CommerceMigration\Service\Guide\ProbeInterface;
use CommerceMigration\Service\Guide\StepExecutor;
use CommerceMigration\Service\Guide\StepRunner;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Shell\Conversation;
use CommerceMigration\Service\Shell\SetupService;
use CommerceMigration\Service\Shell\SystemCheckInterface;
use CommerceMigration\Service\Shell\Understander;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

final class ShellTest extends TestCase
{
    private const YES_NO = ['yes' => 'go ahead', 'no' => 'stop'];

    private string $dir;

    private BufferedOutput $output;

    /** @var bool[] */
    private array $approved = [];

    protected function setUp(): void
    {
        $this->dir = (string) realpath(sys_get_temp_dir()) . '/shell' . bin2hex(random_bytes(4));
        mkdir($this->dir, 0700, true);
        $this->output = new BufferedOutput();
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
        putenv('MIGRATE_OLD_PASSWORD');
        putenv('MIGRATE_COPY_PASSWORD');
        putenv('MIGRATE_NEW_PASSWORD');
    }

    public function testAMisspelledWordIsAskedAboutAndRunsOnlyWhenConfirmed(): void
    {
        $this->assertSame('status', $this->talk(['stauts', 'yes'])->choose('Next?', self::YES_NO));
        $this->assertStringContainsString('Did you mean "status"', $this->output->fetch());

        $this->assertSame('no', $this->talk(['stauts', 'no', 'no'])->choose('Next?', self::YES_NO));
    }

    public function testASuggestedYesIsNeverTakenForAYes(): void
    {
        $talk = $this->talk(['go on then', '1', 'no'], '{"words": ["yes", "show"]}');

        $this->assertSame('no', $talk->choose('Run it?', self::YES_NO));
        $this->assertStringContainsString('type yes', $this->output->fetch());
    }

    public function testTheModelCanOnlyPickListedWords(): void
    {
        $understander = $this->understander('{"words": ["drop database", "status"]}');

        $meant = $understander->execute('do the thing now', ['status' => 'checklist']);

        $this->assertSame(['kind' => 'suggest', 'choices' => ['status']], $meant);
    }

    public function testARequestToDestroyIsNeverOfferedAWord(): void
    {
        $understander = $this->understander('{"words": ["yes"]}');

        $meant = $understander->execute('drop the old database', ['yes' => 'run it']);

        $this->assertSame(['kind' => 'none', 'choices' => []], $meant);
    }

    public function testAStepThatAsksToRemoveRunsAgainOnlyAfterItsOwnYes(): void
    {
        $this->assertNull($this->convert(false));
        $this->assertSame([false], $this->approved);

        $this->assertTrue($this->convert(true));
        $this->assertSame([false, true], $this->approved);
    }

    private function convert(bool $yes): ?bool
    {
        $command = new Command('convert');
        foreach (['copy', 'open-source', 'status', 'output'] as $option) {
            $command->addOption($option, null, InputOption::VALUE_REQUIRED);
        }

        $command->addOption('approve-removals', null, InputOption::VALUE_NONE);
        $command->setCode(function (InputInterface $input, OutputInterface $output): int {
            if (!$input->getOption('approve-removals')) {
                $output->writeln('Run again with --approve-removals to convert.');

                return 0;
            }

            (new StageStore())->record($this->dir . '/status.yaml', 'convert', StageStore::DONE, 'db');

            return 0;
        });
        $application = new Application();
        $application->add($command);
        $probe = $this->createMock(ProbeInterface::class);
        $probe->method('look')->willReturn([]);
        $executor = new StepExecutor(new StepRunner(), new GuideStore(), $probe, new StageStore());

        return $executor->execute(
            $application,
            'convert',
            [],
            $this->dir,
            fn (): OutputInterface => $this->output,
            function () use ($yes): bool {
                $this->approved[] = $yes;

                return $yes;
            }
        );
    }

    public function testWithoutTheModelAListedWordInASentenceIsStillFound(): void
    {
        $meant = $this->understander(null)->execute('show me the log please', ['log' => 'the log', 'quit' => 'x']);

        $this->assertSame(['log'], $meant['choices']);
    }

    public function testNothingOnTopicAndNothingTypedDoNothing(): void
    {
        $this->expectException(QuitException::class);

        try {
            $this->talk(['make me a coffee', ''], '{"words": []}')->choose('Run it?', self::YES_NO);
        } finally {
            $shown = $this->output->fetch();
            $this->assertStringContainsString('only help with this migration', $shown);
            $this->assertStringContainsString('waiting for your answer', $shown);
        }
    }

    public function testNoFolderIsCreatedWithoutYes(): void
    {
        $folder = $this->dir . '/run';

        try {
            $this->service()->folder($this->talk([$folder, 'no']), '');
        } catch (QuitException $exception) {
            $this->assertDirectoryDoesNotExist($folder);
        }

        $this->assertSame($folder, $this->service()->folder($this->talk(['yes']), $folder));
        $this->assertFileExists($folder . '/guide.yaml');
    }

    public function testTheSetUpWritesTemplatesAsksPermissionAndKeepsNoPassword(): void
    {
        $old = $this->dir . '/old';
        $new = $this->dir . '/new';
        mkdir($old, 0700);
        mkdir($new . '/app/etc', 0700, true);
        foreach ([$old . '/composer.json', $new . '/composer.lock', $new . '/app/etc/env.php'] as $file) {
            file_put_contents($file, '{}');
        }

        $folder = $this->dir . '/run';
        mkdir($folder, 0700);
        $talk = $this->talk(['done', 'sesame1', 'sesame2', 'sesame3', 'yes', '/nowhere', $old, $new]);

        $settings = $this->service()->execute($talk, $folder);

        $this->assertSame($old, $settings['project']);
        $this->assertSame($new, $settings['target']);
        $written = implode('', array_map('file_get_contents', glob($folder . '/{,databases/}*.yaml', GLOB_BRACE)));
        $this->assertStringNotContainsString('sesame', $written . $this->output->fetch());
        $this->assertStringContainsString('mysql permission', $written);
    }

    private function service(): SetupService
    {
        // Any folder with mysqldump passes on a real machine; this test names its own.
        $bin = $this->dir . '/bin';
        if (!is_dir($bin)) {
            mkdir($bin, 0700);
            file_put_contents($bin . '/mysqldump', '');
            chmod($bin . '/mysqldump', 0700);
        }

        $system = $this->createMock(SystemCheckInterface::class);
        $system->method('database')->willReturn('');
        $system->method('mysqlPath')->willReturn($bin);

        return new SetupService($system, new GuideStore());
    }

    private function understander(?string $reply): Understander
    {
        $model = $this->createMock(ModelClientInterface::class);
        if ($reply === null) {
            $model->method('complete')->willThrowException(new ModelException('off'));
        }

        $model->method('complete')->willReturn((new ModelReply())->setContent((string) $reply));

        return new Understander($model, 'a-model');
    }

    private function talk(array $typed, ?string $reply = null): Conversation
    {
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, implode("\n", $typed) . "\n");
        rewind($stream);
        $input = new ArrayInput([]);
        $input->setStream($stream);

        return new Conversation($input, $this->output, $this->understander($reply));
    }
}
