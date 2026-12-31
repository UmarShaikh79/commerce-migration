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
    private const LOG = '/var/log/system.log';

    public function __construct(
        private readonly ProcessRunner $runner,
        private readonly ErrorParser $errors,
        private readonly CompileFixer $fixer,
        private readonly KnownFix $known,
        private readonly ModuleSwitch $modules,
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
     * @param bool $goOn Whether to switch off what cannot be fixed and carry on.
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
        callable $say,
        bool $goOn = true
    ): bool {
        // The console folds long errors to the width of a terminal, which would cut file names apart.
        putenv('COLUMNS=100000');
        $call = [...$php, 'bin/magento', ...$arguments, '--no-interaction'];
        [$code, $output] = $this->attempt($project, $call);
        while ($code !== 0) {
            $error = $this->errors->execute($output, $project);
            $say('Fixing: ' . ($error->getFile() ?: 'an error with no file') . ' line ' . $error->getLine());
            $next = $this->fix($project, $call, $error, $model, $maxFixes, $result, $say);
            if ($next === null && $goOn) {
                $call = $this->without($project, $call, $error, $result, $say);
                $next = $call === null ? null : $this->attempt($project, $call);
            }

            if ($next === null) {
                break;
            }

            [$code, $output] = $next;
        }

        if ($code === 0) {
            $result->setUnfixed('');

            return true;
        }

        $result->setStoppedAt($step)->setOutput(substr($output, -4000));

        return false;
    }

    /**
     * Magento may hide the real error behind a later one and write it only to its log, so what the step added to
     * the log is read along with what it printed.
     *
     * @return array{0: int, 1: string}
     */
    private function attempt(string $project, array $call): array
    {
        $log = $project . self::LOG;
        clearstatcache(true, $log);
        $before = is_file($log) ? (int) filesize($log) : 0;
        [$code, $output] = $this->runner->run($call, $project);
        if ($code === 0 || !is_file($log)) {
            return [$code, $output];
        }

        $added = (string) file_get_contents($log, false, null, $before);

        return [$code, $output . "\n" . $added];
    }

    /**
     * Switches off the module the error comes from.
     *
     * @return string[]|null The step's command without it, or null when there is nothing to switch off.
     */
    private function without(string $project, array $call, CompileError $error, BuildResult $result, callable $say): ?array
    {
        $off = [];
        foreach ($this->modules->find($project, $error) as $module) {
            if (!$this->modules->switchOff($project, $module)) {
                continue;
            }

            $off[] = $module;
            $why = $error->getFile() === '' ? $error->getMessage() : $error->getFile() . ': ' . $error->getMessage();
            $result->setSwitchedOff($result->getSwitchedOff() + [$module => substr($why, 0, 400)]);
            $this->modules->remember($project, $module, substr($why, 0, 400));
            $say('Switched off ' . $module . ' and going on.');
        }

        if ($off === []) {
            return null;
        }

        $this->modules->forgetGenerated($project);
        $this->commits->save($project, ['app/etc/config.php', ModuleSwitch::MEMORY], 'Switch off: ' . implode(', ', $off));

        return array_values(array_diff($call, $off));
    }

    /**
     * A rule where one fits, the model otherwise.
     *
     * @return array{0: int, 1: string}|null The step's new result, or null when the error stays.
     */
    private function fix(
        string $project,
        array $call,
        CompileError $error,
        string $model,
        int $maxFixes,
        BuildResult $result,
        callable $say
    ): ?array {
        // A vendor file is never edited, so there is nothing to ask the model.
        if (str_starts_with($error->getFile(), 'vendor/')) {
            $result->setUnfixed($error->getFile() . ' is third-party code, which is not edited.');
            $say('Third-party code: ' . $error->getFile());

            return null;
        }

        $known = $this->known->execute($project, $error);
        if ($known !== null) {
            $next = $this->keepIfProved($project, $call, $error, $known, $result, $say);
            if ($next !== null) {
                return $next;
            }
        }

        $rejected = $this->whyNotTheModel($model, $maxFixes, $result);
        if ($rejected === '') {
            for ($try = 1; $try <= self::TRIES; $try++) {
                try {
                    $answer = $this->fixer->execute($project, $error, $model, $rejected);
                } catch (ModelException | BoundaryException | PatchException $exception) {
                    $rejected = $exception->getMessage();
                    continue;
                }

                $next = $this->keepIfProved($project, $call, $error, $answer, $result, $say);
                if ($next !== null) {
                    $result->setByModel([...$result->getByModel(), $error->getFile()]);

                    return $next;
                }

                $rejected = 'The step still stopped there after your change.';
            }
        }

        $result->setUnfixed(trim($error->getFile() . ' line ' . $error->getLine() . ': ' . $rejected));
        $say('Not fixed: ' . $rejected);

        return null;
    }

    private function whyNotTheModel(string $model, int $maxFixes, BuildResult $result): string
    {
        if ($model === '') {
            return 'No rule fits this error, and the model is switched off.';
        }

        if (count($result->getByModel()) >= $maxFixes) {
            return 'The model has made as many fixes as --max-fixes allows.';
        }

        return '';
    }

    /**
     * @param array{0: string, 1: string} $answer New file content and what was done.
     * @return array{0: int, 1: string}|null The step's new result, or null after putting the file back.
     */
    private function keepIfProved(
        string $project,
        array $call,
        CompileError $error,
        array $answer,
        BuildResult $result,
        callable $say
    ): ?array {
        [$content, $reason] = $answer;
        $path = $project . '/' . $error->getFile();
        $before = (string) file_get_contents($path);
        file_put_contents($path, $content);
        $next = $this->attempt($project, $call);
        if (!$this->isProved($project, $error, $content, $next)) {
            file_put_contents($path, $before);

            return null;
        }

        $result->setFixed([...$result->getFixed(), $error->getFile() . ': ' . $reason]);
        $this->commits->save($project, [$error->getFile()], 'Fix: ' . $error->getFile());
        $say('Fixed.');

        return $next;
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

        // The same words in another file are another error: one mistake is often made in several places.
        $now = $this->errors->execute($next[1], $project);
        if ($now->getFile() === '') {
            return $now->getMessage() !== $error->getMessage();
        }

        if ($now->getFile() !== $error->getFile()) {
            return true;
        }

        [$first, $last] = $this->methods->execute($content, $error->getLine());

        return $now->getLine() < $first || $now->getLine() > $last;
    }
}
