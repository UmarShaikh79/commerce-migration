<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);
namespace CommerceMigration\Tests\Unit\Service\Guide;

use CommerceMigration\Command\StartCommand;
use CommerceMigration\Exception\ProbeException;
use CommerceMigration\Service\Guide\GuideStore;
use CommerceMigration\Service\Guide\ProbeInterface;
use CommerceMigration\Service\Guide\StateService;
use CommerceMigration\Service\Guide\StepRunner;
use CommerceMigration\Service\Stage\StageStore;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class GuideTest extends TestCase
{
    private string $dir;

    /** @var array<string, array> */
    private array $seen = [];

    private bool $reachable = true;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/guide' . bin2hex(random_bytes(4));
        mkdir($this->dir, 0700, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    public function testAChangeSendsEveryLaterStepBack(): void
    {
        $this->passedUpTo(['assess', 'code', 'copy']);
        $this->assertSame(['done', 'done', 'done', 'to do'], array_slice($this->states(), 0, 4));

        $this->seen['code'] = ['patches applied' => 'another'];

        $this->assertSame(['done', 'changed', 'to do', 'to do'], array_slice($this->states(), 0, 4));
    }

    public function testAChangedStepLosesItsPassBeforeItRunsAgain(): void
    {
        $this->passedUpTo(['assess', 'code', 'copy']);

        $this->stateService()->reopen($this->dir, 'copy');

        $this->assertSame('failed', (new StageStore())->read($this->dir . '/status.yaml')['copy']['state']);
        $this->assertNotSame('done', $this->states()[2]);
    }

    public function testWhatCannotBeLookedAtIsNeverDone(): void
    {
        $this->passedUpTo(['assess']);
        $this->reachable = false;

        $this->assertSame('unknown', $this->states()[0]);
    }

    public function testAStepRecordedAsPassedIsNotBelievedWithoutItsStageRecord(): void
    {
        $this->passedUpTo(['assess', 'code']);
        (new GuideStore())->add($this->dir, ['step' => 'copy', 'result' => 'passed']);

        $this->assertSame('to do', $this->states()[2]);
    }

    public function testAnApprovalIsOnlyAskedWhenTheStepNamedIt(): void
    {
        $runner = new StepRunner();

        $asked = $runner->approvalAsked('Run again with --approve-removals to convert.', []);

        $this->assertSame('--approve-removals', $asked);
        $this->assertSame('', $runner->approvalAsked('--approve-removals', ['--approve-removals' => true]));
        $this->assertArrayNotHasKey('--approve-removals', $runner->arguments('convert', [], $this->dir));
    }

    public function testNothingRunsWithoutYes(): void
    {
        (new GuideStore())->saveSettings($this->dir, ['project' => $this->dir]);
        $command = new StartCommand(new GuideStore(), $this->stateService(), new StepRunner(), $this->probe());
        $application = new Application();
        $application->add($command);
        $tester = new CommandTester($application->find('start'));
        $tester->setInputs(['no idea', 'stop']);

        $tester->execute(['--run' => $this->dir]);

        $this->assertStringContainsString('Stopped', $tester->getDisplay());
        $this->assertFileDoesNotExist($this->dir . '/journal.yaml');
    }

    private function passedUpTo(array $steps): void
    {
        $store = new GuideStore();
        foreach ($steps as $step) {
            $this->seen[$step] = ['patches applied' => 'none'];
            $store->add($this->dir, ['step' => $step, 'result' => 'passed', 'seen' => $this->seen[$step]]);
            if ($step === 'copy') {
                (new StageStore())->record($this->dir . '/status.yaml', 'copy', StageStore::DONE, 'db');
            }
        }
    }

    private function states(): array
    {
        return array_map(
            static fn ($state): string => $state->getState(),
            $this->stateService()->execute([], $this->dir)
        );
    }

    private function stateService(): StateService
    {
        return new StateService(new StageStore(), new GuideStore(), $this->probe());
    }

    private function probe(): ProbeInterface
    {
        $probe = $this->createMock(ProbeInterface::class);
        $probe->method('look')->willReturnCallback(function (string $step): array {
            if (!$this->reachable) {
                throw new ProbeException('off');
            }

            return $this->seen[$step] ?? [];
        });

        return $probe;
    }
}
