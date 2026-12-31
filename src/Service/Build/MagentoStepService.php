<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Data\Build\BuildResult;
use CommerceMigration\Data\Build\CompileError;
use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Exception\ModelException;
use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Apply\ProcessRunner;

/**
 * Runs a bin/magento step. While it fails, the model fixes one error at a time, and a fix stays only when the
 * step no longer stops on that error.
 */
class MagentoStepService
{
    private const TRIES = 2;

    public function __construct(
        private readonly ProcessRunner $runner,
        private readonly ErrorParser $errors,
        private readonly CompileFixer $fixer,
        private readonly MethodRange $methods,
        private readonly ProjectCommits $commits
    ) {
    }

    /**
     * @param string $project
     * @param string[] $arguments For bin/magento.
     * @param string[] $php Starts PHP, with anything that has to be around it.
     * @param string $step Name shown to the person.
     * @param string $model Nothing to fix no errors.
     * @param int $maxFixes Errors the model may work on in this run.
     * @param BuildResult $result
     * @param callable $say
     * @return bool Whether the step passed.
     */
    public function execute(
        string $project,
        array $arguments,
        array $php,
        string $step,
        string $model,
        int $maxFixes,
        BuildResult $result,
        callable $say
    ): bool {
        $call = [...$php, 'bin/magento', ...$arguments, '--no-interaction'];
        [$code, $output] = $this->runner->run($call, $project);
        while ($code !== 0) {
            $error = $this->errors->execute($output, $project);
            if (!$this->mayFix($model, $maxFixes, $result)) {
                break;
            }

            $say('Fixing: ' . ($error->getFile() ?: 'an error with no file') . ' line ' . $error->getLine());
            $next = $this->fix($project, $call, $error, $model, $result, $say);
            if ($next === null) {
                break;
            }

            [$code, $output] = $next;
        }

        if ($code === 0) {
            return true;
        }

        $result->setStoppedAt($step)->setOutput(substr($output, -4000));

        return false;
    }

    private function mayFix(string $model, int $maxFixes, BuildResult $result): bool
    {
        if ($model === '') {
            return false;
        }

        return count($result->getFixed()) < $maxFixes;
    }

    /**
     * @return array{0: int, 1: string}|null The step's new result, or null when the error stays.
     */
    private function fix(
        string $project,
        array $call,
        CompileError $error,
        string $model,
        BuildResult $result,
        callable $say
    ): ?array {
        $rejected = '';
        for ($try = 1; $try <= self::TRIES; $try++) {
            try {
                [$content, $reason] = $this->fixer->execute($project, $error, $model, $rejected);
            } catch (ModelException | BoundaryException | PatchException $exception) {
                $rejected = $exception->getMessage();
                continue;
            }

            $path = $project . '/' . $error->getFile();
            $before = (string) file_get_contents($path);
            file_put_contents($path, $content);
            $next = $this->runner->run($call, $project);
            if ($this->isProved($project, $error, $content, $next)) {
                $result->setFixed([...$result->getFixed(), $error->getFile() . ': ' . $reason]);
                $this->commits->save($project, [$error->getFile()], 'Fix by the model: ' . $error->getFile());
                $say('Fixed.');

                return $next;
            }

            file_put_contents($path, $before);
            $left = $this->errors->execute($next[1], $project)->getMessage();
            $rejected = 'After your change the step still stopped there: ' . substr($left, 0, 300);
        }

        $result->setUnfixed(trim($error->getFile() . ' line ' . $error->getLine() . ': ' . $rejected));
        $say('Not fixed: ' . $rejected);

        return null;
    }

    /**
     * The step passes, or stops somewhere else. A new error inside the method that was just changed counts against
     * the change.
     */
    private function isProved(string $project, CompileError $error, string $content, array $next): bool
    {
        if ($next[0] === 0) {
            return true;
        }

        $now = $this->errors->execute($next[1], $project);
        if ($now->getMessage() === $error->getMessage()) {
            return false;
        }

        if ($now->getFile() !== $error->getFile()) {
            return true;
        }

        [$first, $last] = $this->methods->execute($content, $error->getLine());

        return $now->getLine() < $first || $now->getLine() > $last;
    }
}
