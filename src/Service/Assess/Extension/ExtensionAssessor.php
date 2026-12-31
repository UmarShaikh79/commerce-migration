<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess\Extension;

use CommerceMigration\Data\Assess\Package;
use CommerceMigration\Service\Assess\FindingFactory;
use CommerceMigration\Service\Assess\ProjectFiles;

/**
 * Third-party extensions and Cloud packages: what the lock file alone does not show.
 */
class ExtensionAssessor
{
    private const ENCODED = '#ionCube Loader|ioncube_loader|\\bsg_load\\(|SourceGuardian#';
    private const ROW_ID = '#[\'".]row_id\\b|\\b[gs]etRowId\\b#';

    private ProjectFiles $files;
    private FindingFactory $findingFactory;

    public function __construct(ProjectFiles $files, FindingFactory $findingFactory)
    {
        $this->files = $files;
        $this->findingFactory = $findingFactory;
    }

    /**
     * @param string $root
     * @param Package[] $extensions Packages no other rule has settled.
     * @param Package[] $cloud
     * @return array
     */
    public function execute(string $root, array $extensions, array $cloud): array
    {
        $enabled = $this->enabledModules($root);
        $findings = [];
        foreach ($extensions as $package) {
            $folder = 'vendor/' . $package->getName();
            $modules = $this->modules($root, $folder);
            if ($modules !== [] && array_intersect_key($enabled, array_flip($modules)) !== []
                && array_filter(array_intersect_key($enabled, array_flip($modules))) === []) {
                $findings[] = $this->finding('extensions.disabled', $package, $modules);
                continue;
            }

            [$encoded, $rowId] = $this->scan($root, $folder);
            if ($encoded !== []) {
                $findings[] = $this->finding('extensions.unreadable', $package, [], $encoded);
            }

            if ($rowId !== []) {
                $findings[] = $this->finding('extensions.row_id', $package, [], $rowId);
            }
        }

        foreach ($cloud as $package) {
            $used = array_keys(array_filter(
                array_intersect_key($enabled, array_flip($this->modules($root, 'vendor/' . $package->getName())))
            ));
            if ($used !== []) {
                $findings[] = $this->finding('dependencies.cloud.keep_used', $package, $used);
            }
        }

        return $findings;
    }

    private function finding(string $rule, Package $package, array $names, array $locations = []): object
    {
        $detail = $names === [] ? (string) $package->getVersion() : implode(', ', $names);

        return $this->findingFactory->create($rule, (string) $package->getName(), $detail, $locations);
    }

    private function scan(string $root, string $folder): array
    {
        $encoded = [];
        $rowId = [];
        foreach ($this->files->list($root, $folder) as $path) {
            if (!str_ends_with($path, '.php') || str_contains($path, '/Test/')) {
                continue;
            }

            $source = $this->files->read($root, $path);
            if (preg_match(self::ENCODED, $source) === 1) {
                $encoded[] = $path;
                continue;
            }

            // A file that already asks for the link field is taken to be written for both editions.
            if (str_contains($source, 'getLinkField')) {
                continue;
            }

            foreach (explode("\n", $source) as $index => $line) {
                if (preg_match(self::ROW_ID, $line) === 1) {
                    $rowId[] = $path . ':' . ($index + 1);
                }
            }
        }

        return [$encoded, $rowId];
    }

    private function modules(string $root, string $folder): array
    {
        $names = [];
        foreach ($this->files->list($root, $folder) as $path) {
            if (str_ends_with($path, 'etc/module.xml')
                && preg_match('#<module\s+name="([A-Za-z0-9_]+)"#', $this->files->read($root, $path), $match) === 1) {
                $names[] = $match[1];
            }
        }

        return $names;
    }

    /**
     * @return array<string, int> Module name => 1 or 0, as config.php has it. Read as text, never run.
     */
    private function enabledModules(string $root): array
    {
        preg_match_all(
            '#\'([A-Za-z0-9]+_[A-Za-z0-9]+)\'\s*=>\s*([01])\\b#',
            $this->files->read($root, 'app/etc/config.php'),
            $matches,
            PREG_SET_ORDER
        );
        $modules = [];
        foreach ($matches as $match) {
            $modules[$match[1]] = (int) $match[2];
        }

        return $modules;
    }
}
