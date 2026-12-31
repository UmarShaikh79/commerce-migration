<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Guide;

use Symfony\Component\Yaml\Yaml;

/**
 * The files of a guided run: the paths it was set up with, and a record that only grows.
 */
class GuideStore
{
    public const PASSED = 'passed';
    public const FAILED = 'failed';
    public const SEEN = 'seen';
    private const SETTINGS = 'guide.yaml';
    private const JOURNAL = 'journal.yaml';

    public function readSettings(string $runDir): array
    {
        $file = $runDir . '/' . self::SETTINGS;

        return is_file($file) ? (array) Yaml::parseFile($file) : [];
    }

    public function saveSettings(string $runDir, array $settings): void
    {
        $this->prepare($runDir);
        file_put_contents($runDir . '/' . self::SETTINGS, Yaml::dump($settings, 2));
    }

    public function add(string $runDir, array $entry): void
    {
        $this->prepare($runDir);
        $line = Yaml::dump([['at' => date('c'), 'by' => get_current_user()] + $entry], 1);
        file_put_contents($runDir . '/' . self::JOURNAL, $line, FILE_APPEND);
    }

    /**
     * @return array|null The newest entry of a step that says how it ran or what was seen.
     */
    public function last(string $runDir, string $step): ?array
    {
        $file = $runDir . '/' . self::JOURNAL;
        $entries = is_file($file) ? (array) Yaml::parseFile($file) : [];
        foreach (array_reverse($entries) as $entry) {
            if (($entry['step'] ?? '') === $step && isset($entry['result'])) {
                return $entry;
            }
        }

        return null;
    }

    private function prepare(string $runDir): void
    {
        if (!is_dir($runDir)) {
            mkdir($runDir, 0700, true);
        }
    }
}
