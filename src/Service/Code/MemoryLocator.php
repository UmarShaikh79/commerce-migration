<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Exception\AssessException;
use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Service\OutputGuard;

/**
 * Says which file remembers a project. It is chosen from the project or by the person, never read from a
 * patches folder, and never lies inside the project.
 */
class MemoryLocator
{
    private string $toolDir;

    private OutputGuard $outputGuard;

    public function __construct(string $toolDir, ?OutputGuard $outputGuard = null)
    {
        $this->toolDir = $toolDir;
        $this->outputGuard = $outputGuard ?? new OutputGuard();
    }

    /**
     * @param string $root Real path of the project.
     * @param string $chosen The person's own file, or nothing for the default.
     * @return string An absolute path.
     * @throws BoundaryException
     */
    public function locate(string $root, string $chosen): string
    {
        $path = $chosen === '' ? $this->defaultPath($root) : $this->chosenPath($chosen);
        $this->assertMemoryFile($path);
        $this->assertOutside($root, $path);

        return $path;
    }

    private function defaultPath(string $root): string
    {
        $name = basename($root) . '-' . substr(hash('sha256', $root), 0, 12);

        return $this->toolDir . '/work/memory/' . $name . '.jsonl';
    }

    private function chosenPath(string $chosen): string
    {
        if (str_contains($chosen, '://')) {
            throw new BoundaryException('--memory takes a file on this machine.');
        }

        if (!str_ends_with($chosen, '.jsonl')) {
            throw new BoundaryException('--memory takes a file ending in .jsonl.');
        }

        return str_starts_with($chosen, '/') ? $chosen : getcwd() . '/' . $chosen;
    }

    private function assertOutside(string $root, string $path): void
    {
        try {
            $this->outputGuard->assertOutsideProject($root, dirname($path));
        } catch (AssessException $exception) {
            throw new BoundaryException('The memory file must be outside the project, without "..": ' . $path);
        }
    }

    private function assertMemoryFile(string $path): void
    {
        if (is_link($path)) {
            throw new BoundaryException('The memory file must not be a link: ' . $path);
        }

        if (!is_file($path)) {
            return;
        }

        $first = (string) (file($path)[0] ?? '');
        if ($first === '') {
            return;
        }

        $row = json_decode($first, true);
        if (!isset($row['place'], $row['outcome'])) {
            throw new BoundaryException('This is not a memory file, so it is left alone: ' . $path);
        }
    }
}
