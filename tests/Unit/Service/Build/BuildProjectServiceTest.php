<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Build;

use CommerceMigration\Data\ModelReply;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Build\BuildFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Runs `build` on a made-up old project and a stand-in for an installed Open Source project.
 */
class BuildProjectServiceTest extends TestCase
{
    private const MODULE = 'app/code/Acme/Shop';

    private string $work;
    private string $old;
    private string $new;
    private CommandTester $tester;

    protected function setUp(): void
    {
        $this->work = sys_get_temp_dir() . '/build-' . bin2hex(random_bytes(6));
        $this->old = $this->work . '/old';
        $this->new = $this->work . '/new';
        $this->oldModule('Acme', 'Shop', <<<'PHP'
<?php
namespace Acme\Shop;

use Magento\CustomerBalance\Model\Balance;
use Acme\Shop\Api\Magento\Data;
use Magento\Gone\Model\Thing;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionFlagFactory;
PHP);
        $this->oldModule('Acme', 'Off', "<?php\n");
        $this->write($this->old . '/app/etc/config.php', "<?php return ['modules' => ['Acme_Off' => 0, 'Vendor_Bought' => 1]];");
        $this->write($this->new . '/vendor/vendor/bought/etc/module.xml', '<module name="Vendor_Bought"/>');

        $this->write($this->new . '/app/etc/env.php', '<?php return [];');
        $this->write($this->new . '/app/etc/config.php', '<?php return [];');
        $this->write($this->new . '/composer.json', '{}');
        $this->write($this->new . '/vendor/magento/module-store/etc/module.xml', '<module name="Magento_Store"/>');
        $this->write($this->new . '/vendor/autoload.php', <<<'PHP'
<?php
return new class {
    public function findFile($class) { return $class === 'Magento\Framework\App\ActionFlag' ? __FILE__ : false; }
    public function getPrefixesPsr4() { return []; }
};
PHP);
        $this->magento(0);
        $toolDir = dirname(__DIR__, 4);
        $this->tester = new CommandTester((new BuildFactory())->createCommand($toolDir, $this->createMock(ModelClientInterface::class)));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->work));
    }

    public function testModulesAreCopiedWithTheReplacementsTheyNeed(): void
    {
        $before = $this->snapshot();

        $status = $this->build();

        self::assertSame(0, $status, $this->tester->getDisplay());
        self::assertFileExists($this->new . '/' . self::MODULE . '/Model.php');
        self::assertDirectoryExists($this->new . '/app/code/CommerceMigration/StoreCredit');
        self::assertSame($before, $this->snapshot(), 'The old project is only read.');
        $calls = (string) file_get_contents($this->new . '/calls.log');
        self::assertStringContainsString('module:enable Acme_Shop CommerceMigration_StoreCredit Vendor_Bought', $calls);
        self::assertStringNotContainsString('Acme_Off', $calls);
        self::assertStringContainsString('setup:di:compile', $calls);
    }

    public function testTheReportListsWhatIsMissing(): void
    {
        $this->build();

        $report = $this->report();
        self::assertStringContainsString('Compile passed.', $report);
        self::assertStringContainsString('CustomerBalance -> StoreCredit', $report);
        self::assertStringContainsString("- Gone: " . self::MODULE . '/Model.php', $report);
        self::assertStringContainsString('- Magento\Gone\Model\Thing', $report);
        self::assertStringNotContainsString('- Data:', $report, 'A folder of their own named Magento is not Magento.');
        self::assertStringNotContainsString('- Magento\Framework\App\ActionFlag', $report, 'Factories are generated.');
    }

    public function testEachStepIsACommitAndASecondRunAddsNothingTwice(): void
    {
        $this->build();
        $this->write($this->new . '/' . self::MODULE . '/Model.php', "<?php\n// mine\n");

        self::assertSame(0, $this->build(), $this->tester->getDisplay());
        self::assertSame("<?php\n// mine\n", file_get_contents($this->new . '/' . self::MODULE . '/Model.php'));
        $log = (string) shell_exec('git -C ' . escapeshellarg($this->new) . ' log --format=%s');
        self::assertStringContainsString('Copy own modules', $log);
        self::assertStringContainsString('Add replacement modules', $log);
    }

    public function testSecretsAndLinksAreLeftBehind(): void
    {
        $this->write($this->old . '/' . self::MODULE . '/auth.json', '{}');
        $this->write($this->old . '/' . self::MODULE . '/dump.sql', 'x');
        symlink($this->old . '/app/etc/config.php', $this->old . '/' . self::MODULE . '/linked.php');

        $this->build();

        foreach (['auth.json', 'dump.sql', 'linked.php'] as $file) {
            self::assertFileDoesNotExist($this->new . '/' . self::MODULE . '/' . $file);
            self::assertStringContainsString('Acme/Shop/' . $file, $this->report());
        }
    }

    public function testAFailedCompileStopsAndSaysWhy(): void
    {
        $this->magento(1);

        self::assertSame(1, $this->build());
        self::assertStringContainsString('Stopped at: Compile.', $this->report());
        self::assertStringContainsString('Class Nothing does not exist', $this->report());
    }

    public function testACommerceProjectIsNeverBuiltInto(): void
    {
        mkdir($this->new . '/vendor/magento/module-staging');

        self::assertSame(1, $this->build());
        self::assertDirectoryDoesNotExist($this->new . '/app/code');
    }

    public function testCommerceModulesThatAPackagePulledInAreRefused(): void
    {
        $this->write($this->new . '/vendor/magento/module-gift-card/etc/module.xml', '<module name="Magento_GiftCard"/>');

        self::assertSame(1, $this->build());
        self::assertStringContainsString('GiftCard', $this->tester->getDisplay());
        self::assertDirectoryDoesNotExist($this->new . '/app/code');
    }

    public function testTheNewProjectMayNotBeInsideTheOldOne(): void
    {
        rename($this->new, $this->old . '/new');
        $this->new = $this->old . '/new';

        self::assertSame(1, $this->build());
        self::assertDirectoryDoesNotExist($this->new . '/app/code');
    }

    public function testTheModelFixesTheErrorAndTheFixIsKeptAsACommit(): void
    {
        $this->brokenModule();
        $this->answer("    public function run(): int\n    {\n        return 0;\n    }");

        self::assertSame(0, $this->build(false), $this->tester->getDisplay());
        self::assertStringContainsString('return 0;', $this->fileInNew('Command.php'));
        self::assertStringContainsString('Fixed: read each commit', $this->report());
        $log = (string) shell_exec('git -C ' . escapeshellarg($this->new) . ' log --format=%s');
        self::assertStringContainsString('Fix: app/code/Acme/Shop/Command.php', $log);
    }

    public function testTheSameMistakeInTwoFilesIsFixedOneAfterTheOther(): void
    {
        $this->brokenModule();
        $code = (string) file_get_contents($this->old . '/' . self::MODULE . '/Command.php');
        $this->write($this->old . '/' . self::MODULE . '/Second.php', str_replace('Command', 'Second', $code));
        $this->write($this->new . '/bin/magento', <<<'PHP'
<?php
foreach (['Command', 'Second'] as $name) {
    $file = getcwd() . '/app/code/Acme/Shop/' . $name . '.php';
    if ($argv[1] === 'setup:di:compile' && !str_contains(file_get_contents($file), 'run(): int')) {
        echo 'PHP Fatal error:  run() must be compatible in ' . $file . ' on line 4';
        exit(1);
    }
}
PHP);
        $this->answer("    public function run(): int\n    {\n        return 0;\n    }");

        self::assertSame(0, $this->build(false), $this->tester->getDisplay());
        self::assertStringContainsString('return 0;', $this->fileInNew('Second.php'));
    }

    public function testADynamicPropertyIsDeclaredWithoutAskingTheModel(): void
    {
        $this->brokenModule();
        $this->write($this->new . '/bin/magento', <<<'PHP'
<?php
$file = getcwd() . '/app/code/Acme/Shop/Command.php';
if ($argv[1] === 'setup:di:compile' && !str_contains(file_get_contents($file), 'public $factory;')) {
    echo 'Deprecated Functionality: Creation of dynamic property Acme\Shop\Command::$factory is deprecated in '
        . $file . ' on line 5';
    exit(1);
}
PHP);
        $this->answer('never asked');

        self::assertSame(0, $this->build(false), $this->tester->getDisplay());
        self::assertStringContainsString("{\n    /** @var mixed */\n    public \$factory;", $this->fileInNew('Command.php'));
    }

    public function testAnErrorThatIsOnlyInTheLogIsFound(): void
    {
        $this->brokenModule();
        $this->write($this->new . '/var/log/system.log', "older line\n");
        $this->write($this->new . '/bin/magento', <<<'PHP'
<?php
$file = getcwd() . '/app/code/Acme/Shop/Command.php';
if ($argv[1] === 'setup:di:compile' && !str_contains(file_get_contents($file), 'run(): int')) {
    file_put_contents('var/log/system.log', 'main.CRITICAL: Deprecated Functionality: old form in ' . $file
        . " on line 4\n", FILE_APPEND);
    echo 'Class "Acme\Shop\Command\Interceptor" does not exist';
    exit(1);
}
PHP);
        $this->answer("    public function run(): int\n    {\n        return 0;\n    }");

        self::assertSame(0, $this->build(false), $this->tester->getDisplay());
    }

    public function testThirdPartyCodeIsSwitchedOffAndTheRunGoesOn(): void
    {
        $this->write($this->new . '/app/etc/config.php', "<?php return ['modules' => ['Vendor_Bought' => 1]];");
        $this->write($this->new . '/vendor/vendor/bought/Broken.php', '<?php');
        $this->write($this->new . '/bin/magento', <<<'PHP'
<?php
$config = require getcwd() . '/app/etc/config.php';
if ($argv[1] === 'setup:di:compile' && ($config['modules']['Vendor_Bought'] ?? 1)) {
    echo 'PHP Fatal error:  old form in ' . getcwd() . '/vendor/vendor/bought/Broken.php on line 1';
    exit(1);
}
PHP);
        $this->answer('never asked');

        self::assertSame(1, $this->build(false), $this->tester->getDisplay());
        self::assertStringContainsString('Compile passed with 1 modules switched off', $this->report());
        self::assertStringContainsString('Vendor_Bought: vendor/vendor/bought/Broken.php', $this->report());
        self::assertStringContainsString('Vendor_Bought', $this->fileInProject('app/etc/build-switched-off.json'));
        self::assertSame('<?php', file_get_contents($this->new . '/vendor/vendor/bought/Broken.php'));
    }

    public function testALaterRunRemembersWhatWasSwitchedOff(): void
    {
        $this->write($this->new . '/app/etc/config.php', "<?php return ['modules' => []];");
        $this->write($this->new . '/app/etc/build-switched-off.json', '{"Acme_Shop": "did not compile"}');
        $this->magento(0);

        self::assertSame(1, $this->build(), $this->tester->getDisplay());
        self::assertStringContainsString('Acme_Shop: did not compile', $this->report());
        self::assertSame(['Acme_Shop' => 0], (require $this->new . '/app/etc/config.php')['modules']);
    }

    private function fileInProject(string $file): string
    {
        return (string) file_get_contents($this->new . '/' . $file);
    }

    public function testMagentoItselfIsNeverSwitchedOff(): void
    {
        $file = '/vendor/magento/module-store/Broken.php';
        $this->write($this->new . $file, '<?php');
        $this->write($this->new . '/bin/magento', "<?php\nif (\$argv[1] === 'setup:di:compile') {\n"
            . "    echo 'PHP Fatal error:  bad in ' . getcwd() . '$file on line 1';\n    exit(1);\n}\n");

        self::assertSame(1, $this->build());
        self::assertStringContainsString('Stopped at: Compile.', $this->report());
    }

    public function testAFixThatLeavesTheErrorIsUndone(): void
    {
        $this->brokenModule();
        $this->answer("    public function run()\n    {\n        // still broken\n    }");
        $before = file_get_contents($this->old . '/' . self::MODULE . '/Command.php');

        self::assertSame(1, $this->build(false, true));
        self::assertSame($before, $this->fileInNew('Command.php'));
        self::assertStringContainsString('Waiting for you', $this->report());
    }

    public function testACodeChangeThatAddsARiskyCallIsNeverWritten(): void
    {
        $this->brokenModule();
        $this->answer("    public function run(): int\n    {\n        return exec('x');\n    }");

        self::assertSame(1, $this->build(false, true));
        self::assertStringNotContainsString('exec', $this->fileInNew('Command.php'));
        self::assertStringContainsString('Rejected by the checks', $this->report());
    }

    public function testThemesAreCopiedAndDeployedOnceTheCodeCompiles(): void
    {
        $theme = '/app/design/frontend/Acme/plain';
        $this->write($this->old . $theme . '/theme.xml', '<theme/>');
        $this->write($this->old . $theme . '/Magento_Reward/templates/a.phtml', 'x');

        self::assertSame(0, $this->build(), $this->tester->getDisplay());
        self::assertFileExists($this->new . $theme . '/theme.xml');
        self::assertStringContainsString('setup:static-content:deploy', (string) file_get_contents($this->new . '/calls.log'));
        self::assertStringContainsString('frontend/Acme/plain/Magento_Reward', $this->report());
    }

    private function brokenModule(): void
    {
        $code = "<?php\nclass Command\n{\n    public function run()\n    {\n    }\n}\n";
        $this->write($this->old . '/' . self::MODULE . '/Command.php', $code);
        $this->write($this->new . '/bin/magento', <<<'PHP'
<?php
$file = getcwd() . '/app/code/Acme/Shop/Command.php';
if ($argv[1] === 'setup:di:compile' && !str_contains(file_get_contents($file), 'run(): int')) {
    echo 'PHP Fatal error:  Declaration of Command::run() must be compatible in ' . $file . ' on line 4';
    exit(1);
}
PHP);
    }

    private function answer(string $code): void
    {
        $model = $this->createMock(ModelClientInterface::class);
        $reply = (new ModelReply())->setContent(json_encode(['status' => 'patch', 'reason' => 'r', 'new_code' => $code]));
        $model->method('complete')->willReturn($reply);
        $this->tester = new CommandTester((new BuildFactory())->createCommand(dirname(__DIR__, 4), $model));
    }

    private function fileInNew(string $name): string
    {
        return (string) file_get_contents($this->new . '/' . self::MODULE . '/' . $name);
    }

    private function build(bool $withoutModel = true, bool $stopOnError = false): int
    {
        return $this->tester->execute([
            'old' => $this->old,
            'new' => $this->new,
            '--output' => $this->work . '/report',
            '--no-model' => $withoutModel,
            '--stop-on-error' => $stopOnError,
        ]);
    }

    private function report(): string
    {
        return (string) file_get_contents($this->work . '/report/build-report.md');
    }

    private function oldModule(string $vendor, string $name, string $code): void
    {
        $folder = $this->old . '/app/code/' . $vendor . '/' . $name;
        $this->write($folder . '/etc/module.xml', '<config><module name="' . $vendor . '_' . $name . '"/></config>');
        $this->write($folder . '/Model.php', $code);
    }

    /**
     * A bin/magento that notes what it was asked and fails compile when told to.
     */
    private function magento(int $compileStatus): void
    {
        $this->write($this->new . '/bin/magento', <<<PHP
<?php
file_put_contents('calls.log', implode(' ', array_slice(\$argv, 1)) . "\\n", FILE_APPEND);
if (\$argv[1] === 'setup:di:compile' && $compileStatus !== 0) {
    echo 'Class Nothing does not exist';
    exit($compileStatus);
}
PHP);
    }

    private function snapshot(): array
    {
        $files = [];
        $all = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->old, \FilesystemIterator::SKIP_DOTS));
        foreach ($all as $file) {
            $files[$file->getPathname()] = md5_file($file->getPathname());
        }

        ksort($files);

        return $files;
    }

    private function write(string $path, string $content): void
    {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $content);
    }
}
