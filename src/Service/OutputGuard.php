<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service;

use CommerceMigration\Exception\AssessException;

/**
 * Keeps everything the tool writes out of the project.
 */
class OutputGuard
{
    /**
     * Create the folder, refusing one inside the project.
     *
     * @param string $projectPath
     * @param string $outputDir
     * @return void
     */
    public function prepare(string $projectPath, string $outputDir): void
    {
        $this->assertOutsideProject($projectPath, $outputDir);
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0700, true);
        }
    }

    /**
     * @param string $projectPath
     * @param string $folder It need not exist yet. Nothing is created.
     * @return void
     * @throws AssessException
     */
    public function assertOutsideProject(string $projectPath, string $folder): void
    {
        if (preg_match('#(^|/)\.\.(/|$)#', $folder) === 1) {
            throw new AssessException('The report folder must not contain "..".');
        }

        $project = stat((string) realpath($projectPath));
        $existing = $folder;
        while (!file_exists($existing)) {
            if (is_link($existing)) {
                throw new AssessException('The report folder goes through a broken link.');
            }

            $existing = dirname($existing);
        }

        $this->assertOutside((string) realpath($existing), $project);
    }

    /**
     * Folders are compared by identity, so another spelling or a link does not get past.
     */
    private function assertOutside(string $folder, array $project): void
    {
        $current = $folder;
        while (true) {
            $stat = stat($current);
            if ([$stat['dev'], $stat['ino']] === [$project['dev'], $project['ino']]) {
                throw new AssessException('The report folder must be outside the project.');
            }

            if (dirname($current) === $current) {
                return;
            }

            $current = dirname($current);
        }
    }
}
