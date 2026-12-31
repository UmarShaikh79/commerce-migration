<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Replay;

use CommerceMigration\Command\ReplayCommand;
use CommerceMigration\Service\Replay\ReplayHistory;
use CommerceMigration\Service\Replay\ReplayPlanValidator;
use CommerceMigration\Service\Stage\StageStore;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Yaml\Yaml;

/**
 * A rehearsal runs the steps in order and stops at the first that fails.
 */
final class ReplayCommandTest extends TestCase
{
    public function testStopsAtTheFirstFailure(): void
    {
        $directory = sys_get_temp_dir() . '/replay-' . uniqid();
        mkdir($directory, 0700, true);
        $plan = $directory . '/plan.yaml';
        file_put_contents($plan, Yaml::dump(['steps' => array_fill_keys(ReplayPlanValidator::STEPS, [])]));
        $ran = [];
        $application = new Application();
        foreach (ReplayPlanValidator::STEPS as $step) {
            $command = new Command($step);
            $command->addOption('status', null, InputOption::VALUE_REQUIRED);
            $command->setCode(function () use (&$ran, $step): int {
                $ran[] = $step;

                return $step === 'upgrade' ? Command::FAILURE : Command::SUCCESS;
            });
            $application->add($command);
        }

        $replay = new ReplayCommand(new ReplayPlanValidator(), new ReplayHistory(), new StageStore(), $directory);
        $application->add($replay);
        $code = (new CommandTester($replay))->execute(['--plan' => $plan]);

        self::assertSame(Command::FAILURE, $code);
        self::assertSame(['copy', 'convert', 'upgrade'], $ran);
    }
}
