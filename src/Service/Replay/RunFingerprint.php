<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Replay;

/**
 * database.replay.match: rehearsals prove something only when the code, the schema and the decisions stayed.
 */
class RunFingerprint
{
    private const TOOL = ['bin', 'config', 'magento', 'resources', 'rules', 'src'];
    private const PROJECT = ['composer.lock', 'app/etc/config.php', 'migration/company.yaml'];

    private string $toolDir;

    public function __construct(string $toolDir)
    {
        $this->toolDir = $toolDir;
    }

    /**
     * @param string $planFile
     * @param array $steps The options of every step; files and project folders among them are read.
     * @return array{code: string, schema: string, decisions: string}
     */
    public function execute(string $planFile, array $steps): array
    {
        $schema = [];
        $decisions = [$planFile];
        foreach ($steps as $options) {
            foreach ((array) $options as $value) {
                if (!is_string($value)) {
                    continue;
                }

                if (is_file($value)) {
                    $decisions[] = $value;
                    continue;
                }

                foreach (is_dir($value) ? self::PROJECT : [] as $file) {
                    $schema[] = $value . '/' . $file;
                }
            }
        }

        return [
            'code' => $this->hash($this->toolFiles()),
            'schema' => $this->hash($schema),
            'decisions' => $this->hash($decisions),
        ];
    }

    private function toolFiles(): array
    {
        $files = [];
        foreach (self::TOOL as $folder) {
            $path = $this->toolDir . '/' . $folder;
            if (!is_dir($path)) {
                continue;
            }

            $items = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($items as $item) {
                $files[] = $item->getPathname();
            }
        }

        return $files;
    }

    private function hash(array $files): string
    {
        $files = array_unique(array_filter($files, 'is_file'));
        sort($files);
        $lines = array_map(static fn (string $file): string => $file . ':' . hash_file('sha256', $file), $files);

        return hash('sha256', implode("\n", $lines));
    }
}
