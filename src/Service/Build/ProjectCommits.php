<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Exception\BuildException;
use CommerceMigration\Service\Apply\ProcessRunner;

/**
 * One commit in the new project for each step, so that any step can be undone.
 */
class ProjectCommits
{
    /** Hooks of the project are not run, and no personal name is taken from the machine. */
    private const GIT = [
        'git', '-c', 'core.hooksPath=/dev/null', '-c', 'commit.gpgsign=false',
        '-c', 'user.name=commerce-migration', '-c', 'user.email=commerce-migration@localhost',
    ];

    /** @var \CommerceMigration\Service\Apply\ProcessRunner */
    private ProcessRunner $runner;

    public function __construct(ProcessRunner $runner)
    {
        $this->runner = $runner;
    }

    /**
     * Makes the project a git copy, with its starting state saved, unless it is one already.
     *
     * @param string $project
     * @return void
     * @throws BuildException
     */
    public function start(string $project): void
    {
        if (is_dir($project . '/.git')) {
            return;
        }

        $this->git($project, ['init', '-q']);
        $this->save($project, ['composer.json', 'app/etc/config.php'], 'Before the build');
    }

    /**
     * @param string $project
     * @param string[] $paths Only these are committed. Magento's ignore file would leave app/code out.
     * @param string $message
     * @return void
     * @throws BuildException
     */
    public function save(string $project, array $paths, string $message): void
    {
        $there = static fn (string $path): bool => file_exists($project . '/' . $path);
        $paths = array_values(array_filter($paths, $there));
        if ($paths === []) {
            return;
        }

        $this->git($project, ['add', '-f', '--', ...$paths]);
        $this->git($project, ['commit', '-q', '--allow-empty', '-m', $message, '--', ...$paths]);
    }

    private function git(string $project, array $arguments): void
    {
        [$code, $output] = $this->runner->run([...self::GIT, ...$arguments], $project);
        if ($code !== 0) {
            throw new BuildException('git ' . $arguments[0] . ' failed in the new project: ' . $output);
        }
    }
}
