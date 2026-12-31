<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Data\Build\Reference;
use CommerceMigration\Exception\BuildException;
use CommerceMigration\Service\Apply\ProcessRunner;
use CommerceMigration\Service\Assess\ProjectFiles;

/**
 * Lists every class the copied code imports that the new project does not have. Compile stops at the first one.
 */
class MissingClassFinder
{
    private const IMPORT = '#^use\s+\\\\?([A-Za-z0-9_]+(?:\\\\[A-Za-z0-9_]+)+)\s*(?:;|\sas\s)#';

    /** @var \CommerceMigration\Service\Assess\ProjectFiles */
    private ProjectFiles $files;

    /** @var \CommerceMigration\Service\Apply\ProcessRunner */
    private ProcessRunner $runner;

    /** @var string */
    private string $script;

    public function __construct(ProjectFiles $files, ProcessRunner $runner, string $script)
    {
        $this->files = $files;
        $this->runner = $runner;
        $this->script = $script;
    }

    /**
     * @param string $project
     * @param string[] $modules Vendor/Module folders under app/code.
     * @param string[] $command Starts PHP, with anything that has to be around it.
     * @return Reference[]
     * @throws BuildException
     */
    public function execute(string $project, array $modules, array $command): array
    {
        $imports = $this->imports($project, $modules);
        $list = (string) tempnam(sys_get_temp_dir(), 'classes');
        file_put_contents($list, json_encode(array_keys($imports)));
        [$code, $output] = $this->runner->run([...$command, $this->script, $project, $list], $project);
        unlink($list);
        $lines = explode("\n", $output);
        $missing = json_decode((string) end($lines), true);
        if ($code !== 0 || !is_array($missing)) {
            throw new BuildException("The new project's autoloader could not be read:\n" . substr($output, -1000));
        }

        sort($missing);

        return array_map(
            static fn (string $name): Reference => (new Reference())->setName($name)->setLocations($imports[$name]),
            $missing
        );
    }

    /**
     * @return array<string, string[]> Class name to the places that import it.
     */
    private function imports(string $project, array $modules): array
    {
        $imports = [];
        foreach ($modules as $module) {
            foreach ($this->files->list($project, 'app/code/' . $module) as $path) {
                $this->collect($project, $path, $imports);
            }
        }

        return $imports;
    }

    private function collect(string $project, string $path, array &$imports): void
    {
        if (str_contains($path, '/Test/')) {
            return;
        }

        if (!str_ends_with($path, '.php')) {
            return;
        }

        foreach (explode("\n", $this->files->read($project, $path)) as $index => $line) {
            if (preg_match(self::IMPORT, $line, $match) === 1) {
                $imports[$match[1]][] = $path . ':' . ($index + 1);
            }
        }
    }
}
