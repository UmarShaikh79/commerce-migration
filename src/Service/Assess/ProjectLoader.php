<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess;

use CommerceMigration\Data\Assess\PatchDeclaration;
use CommerceMigration\Data\Assess\Project;
use CommerceMigration\Exception\AssessException;
use CommerceMigration\Mapper\Assess\PackageMapper;

/**
 * Loads the Composer files and the patches of a project.
 */
class ProjectLoader
{
    /** @var \CommerceMigration\Service\Assess\ProjectFiles */
    private ProjectFiles $files;

    /** @var \CommerceMigration\Mapper\Assess\PackageMapper */
    private PackageMapper $packageMapper;

    public function __construct(ProjectFiles $files, PackageMapper $packageMapper)
    {
        $this->files = $files;
        $this->packageMapper = $packageMapper;
    }

    /**
     * @param string $path
     * @return Project
     */
    public function execute(string $path): Project
    {
        $root = realpath($path);
        if ($root === false) {
            throw new AssessException('Project folder not found: ' . $path);
        }

        $composer = $this->files->readJson($root, 'composer.json');
        $lock = $this->files->readJson($root, 'composer.lock');
        $packages = array_map([$this->packageMapper, 'map'], (array) ($lock['packages'] ?? []));
        $patches = array_merge($this->hotfixes($root), $this->composerPatches($root, $composer));

        $project = new Project();
        $project->setRoot($root);
        $project->setPackages($packages);
        $project->setPatches($patches);

        return $project;
    }

    /**
     * @return PatchDeclaration[]
     */
    private function hotfixes(string $root): array
    {
        $patches = [];
        foreach ($this->files->list($root, 'm2-hotfixes') as $path) {
            $content = $this->files->read($root, $path);
            preg_match_all('#^(?:\+\+\+|---) (?:[ab]/)?(\S+)#m', $content, $matches);
            $targets = array_diff($matches[1], ['/dev/null']);
            $patches[] = $this->patch($path, array_values(array_unique($targets)));
        }

        return $patches;
    }

    /**
     * @param string $root
     * @param array<string, mixed> $composer
     * @return PatchDeclaration[]
     */
    private function composerPatches(string $root, array $composer): array
    {
        $declared = (array) ($composer['extra']['patches'] ?? []);
        $file = (string) ($composer['extra']['patches-file'] ?? '');
        if ($file !== '') {
            $fromFile = $this->files->readJson($root, $file);
            $declared = array_merge_recursive($declared, (array) ($fromFile['patches'] ?? []));
        }

        $patches = [];
        foreach ($declared as $package => $entries) {
            $patches = array_merge($patches, $this->packagePatches((string) $package, (array) $entries));
        }

        return $patches;
    }

    /**
     * @param string $package
     * @param array<int|string, mixed> $entries
     * @return PatchDeclaration[]
     */
    private function packagePatches(string $package, array $entries): array
    {
        $patches = [];
        foreach (array_keys($entries) as $description) {
            $patches[] = $this->patch($package . ': ' . $description, ['vendor/' . $package . '/']);
        }

        return $patches;
    }

    /**
     * @param string $source
     * @param string[] $targets
     * @return PatchDeclaration
     */
    private function patch(string $source, array $targets): PatchDeclaration
    {
        $patch = new PatchDeclaration();
        $patch->setSource($source);
        $patch->setTargets($targets);

        return $patch;
    }
}
