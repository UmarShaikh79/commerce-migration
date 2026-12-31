<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Data\Build\Reference;
use CommerceMigration\Data\Build\Replacements;
use CommerceMigration\Service\Assess\ProjectFiles;

/**
 * Finds the Magento modules the copied code names that the new project does not have.
 */
class NeedFinder
{
    private const EXTENSIONS = ['php', 'phtml', 'xml', 'js', 'json', 'graphqls', 'html'];
    private const REFERENCE = '#(?<![A-Za-z0-9_]\\\\)(?<![A-Za-z0-9_]\\\\\\\\)\bMagento(?:_|\\\\{1,2})([A-Z][A-Za-z0-9]+)|magento/module-([a-z0-9-]+)#';

    /** Parts of Magento that are not modules. */
    private const LIBRARIES = ['Framework', 'Setup', 'TestFramework'];

    /** @var \CommerceMigration\Service\Assess\ProjectFiles */
    private ProjectFiles $files;

    public function __construct(ProjectFiles $files)
    {
        $this->files = $files;
    }

    /**
     * @param string $project
     * @param string[] $modules Vendor/Module folders under app/code.
     * @param string[] $installed Names of the Magento modules the project has.
     * @param Replacements $replacements
     * @return Reference[]
     */
    public function execute(string $project, array $modules, array $installed, Replacements $replacements): array
    {
        $known = array_flip([...$installed, ...self::LIBRARIES]);
        $found = [];
        foreach ($modules as $module) {
            foreach ($this->files->list($project, 'app/code/' . $module) as $path) {
                $this->collect($project, $path, $known, $found);
            }
        }

        ksort($found);
        $references = [];
        foreach ($found as $name => $locations) {
            $references[] = (new Reference())
                ->setName($name)
                ->setReplacements((array) ($replacements->getReplaces()[$name] ?? []))
                ->setLocations($locations);
        }

        return $references;
    }

    private function collect(string $project, string $path, array $known, array &$found): void
    {
        if (str_contains($path, '/Test/')) {
            return;
        }

        if (!in_array(pathinfo($path, PATHINFO_EXTENSION), self::EXTENSIONS, true)) {
            return;
        }

        foreach (explode("\n", $this->files->read($project, $path)) as $index => $line) {
            preg_match_all(self::REFERENCE, $line, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                $name = isset($match[2]) ? str_replace('-', '', ucwords($match[2], '-')) : $match[1];
                if (isset($known[$name])) {
                    continue;
                }

                $found[$name][] = $path . ':' . ($index + 1);
            }
        }
    }
}
