<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Replay;

use Symfony\Component\Yaml\Yaml;

/**
 * What each rehearsal did and how long it took.
 */
class ReplayHistory
{
    private const NEEDED = 2;

    /**
     * @param string $file
     * @param bool $passed
     * @param array<string, int> $seconds Step => time taken.
     * @return void
     */
    public function add(string $file, bool $passed, array $seconds, array $fingerprint = []): void
    {
        $runs = $this->read($file);
        $runs[] = ['at' => date('c'), 'passed' => $passed, 'seconds' => $seconds, 'fingerprint' => $fingerprint];
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }

        file_put_contents($file, Yaml::dump($runs, 3));
    }

    /**
     * @return bool True when the last two rehearsals both passed.
     */
    public function isRehearsed(string $file): bool
    {
        $last = array_slice($this->read($file), -self::NEEDED);

        return count($last) === self::NEEDED && !in_array(false, array_column($last, 'passed'), true)
            && $this->changed($file) === [];
    }

    /**
     * @param string $file
     * @return string[] What differed between the last two runs.
     */
    public function changed(string $file): array
    {
        $last = array_slice($this->read($file), -self::NEEDED);
        if (count($last) < self::NEEDED) {
            return [];
        }

        [$before, $after] = array_map(static fn (array $run): array => $run['fingerprint'] ?? [], $last);

        return array_keys(array_diff_assoc($after, $before) + array_diff_key($before, $after));
    }

    private function read(string $file): array
    {
        return is_file($file) ? (array) Yaml::parseFile($file) : [];
    }
}
