<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

/**
 * What the project's mview.xml files say about the tables an indexer watches.
 */
class ViewSubscriptions
{
    private const FILES = [
        '/app/code/*/*/etc/mview.xml',
        '/vendor/*/*/etc/mview.xml',
        '/vendor/*/*/*/etc/mview.xml',
        '/vendor/*/*/*/*/etc/mview.xml',
    ];

    /**
     * @param string $projectDir
     * @return string[] Views that are declared and watch no table, so Magento makes no trigger for them.
     */
    public function tableless(string $projectDir): array
    {
        $tables = [];
        foreach (self::FILES as $pattern) {
            foreach (glob($projectDir . $pattern) ?: [] as $file) {
                $this->read($file, $tables);
            }
        }

        return array_keys(array_filter($tables, static fn (int $count): bool => $count === 0));
    }

    /**
     * @param string $projectDir The test project.
     * @return array<string, string[]> The tables each view watches, by view.
     */
    public function tables(string $projectDir): array
    {
        $tables = [];
        foreach (self::FILES as $pattern) {
            foreach (glob($projectDir . $pattern) ?: [] as $file) {
                $this->readNames($file, $tables);
            }
        }

        return $tables;
    }

    private function readNames(string $file, array &$tables): void
    {
        $xml = simplexml_load_string((string) file_get_contents($file));
        if ($xml === false) {
            return;
        }

        foreach ($xml->view as $view) {
            foreach ($view->subscriptions->table ?? [] as $table) {
                $tables[(string) $view['id']][] = (string) $table['name'];
            }
        }
    }

    private function read(string $file, array &$tables): void
    {
        $xml = simplexml_load_string((string) file_get_contents($file));
        if ($xml === false) {
            return;
        }

        foreach ($xml->view as $view) {
            $id = (string) $view['id'];
            $tables[$id] = ($tables[$id] ?? 0) + count($view->subscriptions->table ?? []);
        }
    }
}
