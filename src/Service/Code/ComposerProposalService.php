<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\Data\Code\ComposerProposal;
use CommerceMigration\Service\Assess\ProjectFiles;

/**
 * Builds a new composer.json from the Open Source template and what the project requires.
 */
class ComposerProposalService
{
    private const REMOVING_RULES = [
        'dependencies.edition.replace',
        'dependencies.commerce.remove',
        'dependencies.b2b.replace',
        'dependencies.cloud.remove',
        'dependencies.vendor.blocked',
    ];

    /** @var \CommerceMigration\Service\Assess\ProjectFiles */
    private ProjectFiles $files;

    /** @var string */
    private string $templateFile;

    /** @var \CommerceMigration\Service\Code\PatchCarryOver */
    private PatchCarryOver $patchCarryOver;

    public function __construct(ProjectFiles $files, string $templateFile)
    {
        $this->files = $files;
        $this->templateFile = $templateFile;
        $this->patchCarryOver = new PatchCarryOver($files);
    }

    /**
     * @param string $root
     * @param Assessment $assessment
     * @return ComposerProposal
     */
    public function execute(string $root, Assessment $assessment, ?array $targetPackages = null): ComposerProposal
    {
        $old = $this->files->readJson($root, 'composer.json');
        $new = $this->files->readJson(dirname($this->templateFile), basename($this->templateFile));
        $rules = $this->rulesBySubject($assessment);
        $removed = [];
        $toResolve = [];
        $undecided = [];

        foreach ((array) ($old['require'] ?? []) as $name => $constraint) {
            if ($name === 'php') {
                continue;
            }

            if (isset($new['require'][$name])) {
                continue;
            }

            $rule = $rules[$name] ?? '';
            if (in_array($rule, self::REMOVING_RULES, true)) {
                $removed[] = $name . ' (' . $rule . ')';
                continue;
            }

            if ($rule === 'dependencies.magento.unknown') {
                $undecided[] = $name;
                continue;
            }

            $new['require'][$name] = $constraint;
            if (str_contains($name, '/')) {
                $toResolve[] = $name . ' ' . $constraint;
            }
        }

        $new = $this->carryOver($old, $new, $rules);
        [$new, $toResolve, $notInTarget] = $this->filterReplaced($new, $toResolve, $targetPackages);
        $gone = array_keys(array_intersect($rules, self::REMOVING_RULES));
        $patches = $this->patchCarryOver->execute($root, $old, $assessment, $gone);
        $new = $this->withPatches($new, $patches['patches']);
        $json = json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $proposal = new ComposerProposal();
        $proposal->setJson($json . "\n");
        $proposal->setRemoved($removed);
        $proposal->setToResolve($toResolve);
        $proposal->setUndecided($undecided);
        $leftOut = array_merge($this->leftOut($old, $new), $this->bundled($root, $assessment, $new), $notInTarget);
        $proposal->setPatches($patches['report']);
        $proposal->setLeftOut($leftOut);

        return $proposal;
    }

    /**
     * @return array<string, string> Package name => dependency rule.
     */
    private function rulesBySubject(Assessment $assessment): array
    {
        $rules = [];
        foreach ($assessment->getFindings() as $finding) {
            if (str_starts_with($finding->getRuleId(), 'dependencies.')) {
                $rules[$finding->getSubject()] = $finding->getRuleId();
            }
        }

        return $rules;
    }

    /**
     * Repositories, development tools and the project's own autoload entries stay.
     */
    private function carryOver(array $old, array $new, array $rules): array
    {
        foreach ((array) ($old['repositories'] ?? []) as $repository) {
            if (!in_array($repository, $new['repositories'], true)) {
                $new['repositories'][] = $repository;
            }
        }

        // A replaced package stays out, unless it is one the migration removes anyway.
        $replace = array_diff_key((array) ($old['replace'] ?? []), $rules);
        if ($replace !== []) {
            $new['replace'] = ($new['replace'] ?? []) + $replace;
        }

        $development = array_diff_key((array) ($old['require-dev'] ?? []), $rules);
        if ($development !== []) {
            $new['require-dev'] = $development;
        }

        foreach ((array) ($old['autoload']['psr-4'] ?? []) as $namespace => $path) {
            $new['autoload']['psr-4'][$namespace] ??= $path;
        }

        $files = array_merge($new['autoload']['files'] ?? [], (array) ($old['autoload']['files'] ?? []));
        $new['autoload']['files'] = array_values(array_unique($files));

        $plugins = (array) ($old['config']['allow-plugins'] ?? []);
        $new['config']['allow-plugins'] = array_merge($plugins, $new['config']['allow-plugins']);

        return $new;
    }

    /**
     * A replaced Magento package stays only when the new store has it. Without a store to look at it is kept and
     * listed to be checked.
     */
    private function filterReplaced(array $new, array $toResolve, ?array $targetPackages): array
    {
        $dropped = [];
        foreach (array_keys((array) ($new['replace'] ?? [])) as $name) {
            if (!str_starts_with((string) $name, 'magento/')) {
                continue;
            }

            if ($targetPackages === null) {
                $toResolve[] = 'replace ' . $name . ': check the new store has it (run with --target)';
                continue;
            }

            if (in_array($name, $targetPackages, true)) {
                continue;
            }

            unset($new['replace'][$name]);
            $dropped[] = 'replace.' . $name . ': the new store does not have this package';
        }

        if (($new['replace'] ?? null) === []) {
            unset($new['replace']);
        }

        return [$new, $toResolve, $dropped];
    }

    private function withPatches(array $new, array $patches): array
    {
        if ($patches === []) {
            return $new;
        }

        $new['extra']['patches'] = $patches;
        // So a patch that no longer applies stops composer install instead of passing unnoticed.
        $new['extra']['composer-exit-on-patch-failure'] = true;

        return $new;
    }

    /**
     * @return string[] Every setting of the old file that the new one does not keep.
     */
    private function leftOut(array $old, array $new): array
    {
        $leftOut = [];
        foreach (['extra', 'config', 'autoload'] as $section) {
            $missing = array_diff_key((array) ($old[$section] ?? []), (array) ($new[$section] ?? []));
            foreach (array_keys($missing) as $key) {
                $leftOut[] = $section . '.' . $key;
            }
        }

        $handled = ['require', 'require-dev', 'replace', 'repositories', 'extra', 'config', 'autoload'];
        foreach (array_keys(array_diff_key($old, $new)) as $key) {
            if (!in_array($key, $handled, true)) {
                $leftOut[] = (string) $key;
            }
        }

        foreach (['classmap', 'exclude-from-classmap', 'psr-0'] as $key) {
            if (!isset($old['autoload'][$key])) {
                continue;
            }

            if ($old['autoload'][$key] !== ($new['autoload'][$key] ?? null)) {
                $leftOut[] = 'autoload.' . $key . ': differs from the template';
            }
        }

        return array_values(array_unique($leftOut));
    }

    /**
     * Third-party extensions that came in through a removed package would disappear without a trace.
     *
     * @return string[]
     */
    private function bundled(string $root, Assessment $assessment, array $new): array
    {
        $lock = $this->files->readJson($root, 'composer.lock');
        $packages = array_column((array) ($lock['packages'] ?? []), null, 'name');
        $extensions = [];
        foreach ($assessment->getUncheckedPackages() as $package) {
            $extensions[$package->getName()] = true;
        }

        $lines = [];
        foreach ($this->rulesBySubject($assessment) as $removed => $rule) {
            if (!in_array($rule, self::REMOVING_RULES, true)) {
                continue;
            }

            $requires = array_keys((array) ($packages[$removed]['require'] ?? []));
            foreach (array_intersect($requires, array_keys($extensions)) as $name) {
                if (!isset($new['require'][$name])) {
                    $lines[] = $name . ': was installed by ' . $removed . '; add it if it is still needed';
                }
            }
        }

        return array_values(array_unique($lines));
    }
}
