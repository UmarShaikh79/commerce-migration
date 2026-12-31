<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Stage;

use CommerceMigration\Exception\VerifyException;
use Symfony\Component\Yaml\Yaml;

/**
 * The record of which stages of one migration are done. It is a file, so a team can share it.
 */
class StageStore
{
    public const RUNNING = 'running';
    public const DONE = 'done';
    public const FAILED = 'failed';

    /** The order stages run in. Each needs the one before it to be done. */
    public const STAGES = ['copy', 'convert', 'upgrade', 'components', 'verify', 'replay', 'live'];

    /**
     * @param string $file
     * @param string $stage
     * @param string $state
     * @param string $database Server and database the stage worked on.
     * @param string $report
     * @return void
     */
    public function record(string $file, string $stage, string $state, string $database, string $report = ''): void
    {
        $stages = $this->read($file);
        $stages[$stage] = [
            'state' => $state,
            'database' => $database,
            'at' => date('c'),
            'by' => get_current_user(),
            'report' => $report,
        ];

        // Whatever came after was built on the earlier result, so it no longer counts.
        $later = array_slice(self::STAGES, (int) array_search($stage, self::STAGES, true) + 1);
        $stages = array_diff_key($stages, array_flip($later));

        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }

        file_put_contents($file, Yaml::dump($stages, 3));
    }

    /**
     * Refuse to start a stage unless the one before it passed, on the same database.
     *
     * @param string $file
     * @param string $stage
     * @param string $database
     * @return void
     * @throws VerifyException
     */
    public function assertMayStart(string $file, string $stage, string $database): void
    {
        $position = array_search($stage, self::STAGES, true);
        if ($position === false) {
            throw new VerifyException('Unknown stage: ' . $stage);
        }

        if ($position === 0) {
            return;
        }

        $before = self::STAGES[$position - 1];
        $record = $this->read($file)[$before] ?? [];
        if (($record['state'] ?? '') !== self::DONE) {
            throw new VerifyException('Stage ' . $stage . ' cannot start: ' . $before . ' has not passed verification.');
        }

        if ($record['database'] !== $database) {
            throw new VerifyException('Stage ' . $stage . ' cannot start: ' . $before . ' passed on another database.');
        }
    }

    /**
     * @return array<string, array<string, string>> Stage => record.
     */
    public function read(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }

        return (array) Yaml::parseFile($file);
    }
}
