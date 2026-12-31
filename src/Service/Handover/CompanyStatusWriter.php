<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Handover;

use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\Service\Upgrade\Module\CompanySettingsLoader;

/**
 * Adds one approved status to the project's company file, keeping what is already there as written.
 */
class CompanyStatusWriter
{
    private CompanySettingsLoader $loader;

    public function __construct(CompanySettingsLoader $loader)
    {
        $this->loader = $loader;
    }

    /**
     * @param string $projectDir
     * @param int $status
     * @param array $answer label, can_login, can_order.
     * @param string $by
     * @param string $date
     * @return void
     * @throws UpgradeException
     */
    public function execute(string $projectDir, int $status, array $answer, string $by, string $date): void
    {
        $file = rtrim($projectDir, '/') . '/' . CompanySettingsLoader::FILE;
        if (isset($this->loader->load($projectDir)->getStatuses()[$status])) {
            throw new UpgradeException("Status $status is already declared in " . CompanySettingsLoader::FILE);
        }

        $before = is_file($file) ? (string) file_get_contents($file) : null;
        $entry = sprintf(
            "    %d: {label: '%s', can_login: %s, can_order: %s}  # approved by %s on %s\n",
            $status,
            str_replace("'", "''", $this->oneLine((string) $answer['label'])),
            $answer['can_login'] ? 'true' : 'false',
            $answer['can_order'] ? 'true' : 'false',
            $this->oneLine($by),
            $date
        );
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0755, true);
        }

        file_put_contents($file, $this->insert((string) $before, $entry));
        $this->assertLoads($projectDir, $status, $file, $before);
    }

    private function insert(string $content, string $entry): string
    {
        $count = 0;
        $result = (string) preg_replace_callback(
            '/^statuses:[ \\t]*\\r?\\n/m',
            static fn (array $match): string => $match[0] . $entry,
            $content,
            1,
            $count
        );
        if ($count === 1) {
            return $result;
        }

        if (preg_match('/^statuses:/m', $content) === 1) {
            throw new UpgradeException('Write "statuses:" on a line of its own, so that a status can be added.');
        }

        $separator = $content === '' || str_ends_with($content, "\n") ? '' : "\n";

        return $content . $separator . "statuses:\n" . $entry;
    }

    private function assertLoads(string $projectDir, int $status, string $file, ?string $before): void
    {
        try {
            $loaded = isset($this->loader->load($projectDir)->getStatuses()[$status]);
        } catch (UpgradeException $exception) {
            $this->restore($file, $before);

            throw $exception;
        }

        if ($loaded) {
            return;
        }

        $this->restore($file, $before);

        throw new UpgradeException('The status could not be added. The file is left as it was.');
    }

    private function restore(string $file, ?string $before): void
    {
        if ($before === null) {
            unlink($file);

            return;
        }

        file_put_contents($file, $before);
    }

    private function oneLine(string $text): string
    {
        return trim((string) preg_replace('/\\s+/', ' ', $text));
    }
}
