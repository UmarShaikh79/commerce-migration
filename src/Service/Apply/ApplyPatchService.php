<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Apply;

use CommerceMigration\Exception\PatchException;

/**
 * Puts approved patches on a new branch of the project, one commit each, and leaves the current branch alone.
 */
class ApplyPatchService
{
    private ProcessRunner $runner;

    private string $php;

    public function __construct(ProcessRunner $runner, string $php)
    {
        $this->runner = $runner;
        $this->php = $php;
    }

    /**
     * @param string $project A git working copy with nothing uncommitted.
     * @param string $patchDir Folder of *.patch files from the code command.
     * @param string[] $only Parts of patch names to apply. Empty applies all.
     * @param string $branch The branch to create.
     * @param bool $compile Whether to run setup:di:compile on the result.
     * @param callable $say
     * @return bool True when every chosen patch is on the branch and the checks passed.
     * @throws PatchException
     */
    public function execute(
        string $project,
        string $patchDir,
        array $only,
        string $branch,
        bool $compile,
        callable $say
    ): bool {
        $patches = $this->chosen($patchDir, $only);
        if ($patches === []) {
            throw new PatchException('No patch to apply in ' . $patchDir);
        }

        if ($this->git($project, ['status', '--porcelain']) !== '') {
            throw new PatchException('The project has uncommitted changes. Commit or remove them first.');
        }

        $current = $this->git($project, ['rev-parse', '--abbrev-ref', 'HEAD']);
        $start = $current === 'HEAD' ? $this->git($project, ['rev-parse', 'HEAD']) : $current;
        $this->git($project, ['checkout', '-q', '-b', $branch]);
        try {
            $passed = true;
            foreach ($patches as $patch) {
                $passed = $this->apply($project, $patch, $say) && $passed;
            }

            if ($compile) {
                $passed = $this->compiles($project, $say) && $passed;
            }
        } finally {
            $this->git($project, ['checkout', '-q', $start]);
        }

        $say("The changes are on branch $branch. Read them, then merge them yourself.");

        return $passed;
    }

    private function chosen(string $patchDir, array $only): array
    {
        $patches = glob(rtrim($patchDir, '/') . '/*.patch') ?: [];
        if ($only === []) {
            return $patches;
        }

        return array_values(array_filter($patches, static function (string $patch) use ($only): bool {
            foreach ($only as $part) {
                if (str_contains(basename($patch), $part)) {
                    return true;
                }
            }

            return false;
        }));
    }

    private function apply(string $project, string $patch, callable $say): bool
    {
        $patch = (string) realpath($patch);
        [$code] = $this->runner->run(['git', 'apply', '--index', $patch], $project);
        if ($code !== 0) {
            $say('NOT APPLIED ' . basename($patch) . ': the file changed since the patch was made.');

            return false;
        }

        $files = explode("\n", $this->git($project, ['diff', '--cached', '--name-only']));
        foreach ($files as $file) {
            if (!str_ends_with($file, '.php')) {
                continue;
            }

            [$code] = $this->runner->run([$this->php, '-l', $file], $project);
            if ($code !== 0) {
                $this->git($project, ['reset', '-q', '--hard']);
                $say('NOT APPLIED ' . basename($patch) . ': ' . $file . ' no longer parses.');

                return false;
            }
        }

        $this->git($project, ['commit', '-q', '-m', 'Use the link field in ' . implode(', ', $files)]);
        $say('applied ' . basename($patch));

        return true;
    }

    private function compiles(string $project, callable $say): bool
    {
        if (!is_file($project . '/bin/magento')) {
            $say('NOT COMPILED: the project has no bin/magento. Compile it in a Magento project before merging.');

            return false;
        }

        $say('Running setup:di:compile');
        $command = [$this->php, '-d', 'memory_limit=-1', 'bin/magento', 'setup:di:compile', '--no-interaction'];
        [$code, $output] = $this->runner->run($command, $project);
        $say($code === 0 ? 'compile passed' : "compile FAILED\n" . substr($output, -2000));

        return $code === 0;
    }

    private function git(string $project, array $arguments): string
    {
        [$code, $output] = $this->runner->run(['git', ...$arguments], $project);
        if ($code !== 0) {
            throw new PatchException('git ' . $arguments[0] . ' failed: ' . $output);
        }

        return $output;
    }
}
