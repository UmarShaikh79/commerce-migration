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
 * Changes a Commerce class name to ours where our module has a class at the same place. No other name is guessed.
 */
class ClassRenamer
{
    private const EXTENSIONS = ['php', 'phtml', 'xml'];

    public function __construct(
        private readonly ProjectFiles $files,
        private readonly Replacements $replacements,
        private readonly string $modulesDir
    ) {
    }

    /**
     * @param string $project
     * @param string[] $modules Vendor/Module folders of the store under app/code.
     * @param Reference[] $missing Classes the project does not have.
     * @return array<string, string> Commerce name to our name, for those that exist.
     */
    public function names(array $missing): array
    {
        $names = [];
        foreach ($missing as $reference) {
            $parts = explode('\\', $reference->getName(), 3);
            $ours = $this->replacements->getReplaces()[$parts[1] ?? ''] ?? [];
            if ($parts[0] !== 'Magento' || $ours === []) {
                continue;
            }

            $rest = (string) preg_replace('/(Factory|Proxy)$/', '', $parts[2] ?? '');
            $file = $this->modulesDir . '/CommerceMigration/' . $ours[0] . '/' . str_replace('\\', '/', $rest) . '.php';
            if (is_file($file)) {
                $names[$reference->getName()] = 'CommerceMigration\\' . $ours[0] . '\\' . $parts[2];
            }
        }

        return $names;
    }

    /**
     * @param string $project
     * @param string[] $modules
     * @param array<string, string> $names
     * @return string[] Files changed.
     */
    public function execute(string $project, array $modules, array $names): array
    {
        $changed = [];
        foreach ($modules as $module) {
            foreach ($this->files->list($project, 'app/code/' . $module) as $path) {
                if ($this->rewrite($project, $path, $names)) {
                    $changed[] = $path;
                }
            }
        }

        return $changed;
    }

    private function rewrite(string $project, string $path, array $names): bool
    {
        if (!in_array(pathinfo($path, PATHINFO_EXTENSION), self::EXTENSIONS, true)) {
            return false;
        }

        $source = $this->files->read($project, $path);
        $changed = $source;
        foreach ($names as $theirs => $ours) {
            $pattern = '/(?<![A-Za-z0-9_])' . preg_quote($theirs, '/') . '(?![A-Za-z0-9_\\\\])/';
            $changed = (string) preg_replace_callback($pattern, static fn (): string => $ours, $changed);
        }

        if ($changed === $source) {
            return false;
        }

        file_put_contents($project . '/' . $path, $changed);

        return true;
    }
}
