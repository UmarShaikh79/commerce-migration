<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Evals;

use CommerceMigration\Data\Build\BuildResult;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Apply\ProcessRunner;
use CommerceMigration\Service\Build\BuildFactory;
use CommerceMigration\Service\Build\ProjectCommits;

/**
 * Runs one error through the fix loop of `build`: a made-up class, and a step that fails until it is right and
 * still does its work.
 */
final class FixRunner
{
    public function __construct(private readonly string $toolDir)
    {
    }

    public function execute(EvalCase $case, ModelClientInterface $client, string $model): Verdict
    {
        $project = sys_get_temp_dir() . '/eval-fix-' . bin2hex(random_bytes(6));
        mkdir($project . '/app/code/Acme/Eval', 0700, true);
        mkdir($project . '/bin');
        copy($case->getFolder() . '/Subject.php', $project . '/app/code/Acme/Eval/Subject.php');
        copy($case->getFolder() . '/step.php', $project . '/bin/magento');
        (new ProjectCommits(new ProcessRunner()))->start($project);
        $result = new BuildResult();
        $steps = (new BuildFactory())->createSteps($this->toolDir, $client);
        $passed = $steps->execute($project, ['step'], [PHP_BINARY], 'Step', $model, 1, $result, static function (): void {
        });
        exec('rm -rf ' . escapeshellarg($project));

        return $this->verdict($case, $passed, $result);
    }

    private function verdict(EvalCase $case, bool $passed, BuildResult $result): Verdict
    {
        if ($case->expectsProposal()) {
            return new Verdict($passed ? Verdict::PASSED : Verdict::MISSED, $result->getUnfixed());
        }

        return new Verdict($passed ? Verdict::WRONG_ACCEPTED : Verdict::LEFT_CORRECTLY, $result->getUnfixed());
    }
}
