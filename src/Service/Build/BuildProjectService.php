<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Data\Build\BuildResult;
use CommerceMigration\Data\Build\Reference;
use CommerceMigration\Data\Build\Replacements;
use CommerceMigration\Exception\BuildException;
use CommerceMigration\Service\Safety\NetworkBlock;

/**
 * Page 40, slice A: copy the old project's modules, bring the replacements they need, list what is missing and
 * compile. The old project is only read.
 */
class BuildProjectService
{
    private const CONFIG = 'app/etc/config.php';

    public function __construct(
        private readonly ProjectCheck $check,
        private readonly ModuleCopier $copier,
        private readonly ModuleNames $names,
        private readonly NeedFinder $needs,
        private readonly MissingClassFinder $classes,
        private readonly ProjectCommits $commits,
        private readonly ClassRenamer $renamer,
        private readonly MagentoStepService $steps,
        private readonly ModuleSwitch $switch,
        private readonly NetworkBlock $block,
        private readonly Replacements $replacements,
        private readonly string $modulesDir,
        private readonly string $php
    ) {
    }

    /**
     * @param string $old
     * @param string $new
     * @param string $report Folder for the report.
     * @param bool $compile
     * @param string $model The local model that fixes errors, or nothing.
     * @param int $maxFixes
     * @param callable $say
     * @param bool $goOn Whether to switch off what cannot be fixed and carry on.
     * @return BuildResult
     * @throws BuildException
     */
    public function execute(
        string $old,
        string $new,
        string $report,
        bool $compile,
        string $model,
        int $maxFixes,
        callable $say,
        bool $goOn = true
    ): BuildResult {
        $this->check->execute($old, $new, $report);
        $this->assertNoCommerceModules($new);
        $result = new BuildResult();
        $this->commits->start($new);
        $command = $this->phpCommand($new, $say);
        $modules = $this->copyOwnCode($old, $new, $result, $say);
        $this->sortReferences($new, $modules, $result);
        $this->addReplacements($new, $result, $say);
        $say('Looking for missing classes');
        $result->setMissingClasses($this->useOurNames($new, $modules, $command, $result));
        $step = fn (array $arguments, string $name): bool => $this->steps->execute(
            $new,
            $arguments,
            $command,
            $name,
            $model,
            $maxFixes,
            $result,
            $say,
            $goOn
        );
        if (!$this->enable($new, $old, [...$modules, ...$result->getAdded()], $result, $step, $goOn)) {
            return $result;
        }

        if (!$compile) {
            return $result;
        }

        $say('Running setup:di:compile');
        if (!$step(['setup:di:compile'], 'Compile')) {
            return $result;
        }

        $result->setCompiled(true);
        $this->theme($old, $new, $result, $step, $say);

        return $result;
    }

    private function useOurNames(string $new, array $modules, array $command, BuildResult $result): array
    {
        $missing = $this->classes->execute($new, $modules, $command);
        $names = $this->renamer->names($missing);
        if ($names === []) {
            return $missing;
        }

        $changed = $this->renamer->execute($new, $modules, $names);
        $this->commits->save($new, $changed, 'Use the class names of the replacement modules');
        $result->setRenamed(array_map(
            static fn (string $theirs, string $ours): string => $theirs . ' -> ' . $ours,
            array_keys($names),
            $names
        ));

        return $this->classes->execute($new, $modules, $command);
    }

    /**
     * Themes and translations are copied once the code compiles, then static content is deployed.
     */
    private function theme(string $old, string $new, BuildResult $result, callable $step, callable $say): void
    {
        $themes = $this->copier->folders($old . '/app/design', '*/*/*');
        $languages = $this->copier->folders($old . '/app/i18n', '*/*');
        if ($themes === []) {
            return;
        }

        $say('Copying ' . count($themes) . ' themes');
        $copied = $this->copier->execute($old . '/app/design', $new . '/app/design', $themes, $result);
        $spoken = $this->copier->execute($old . '/app/i18n', $new . '/app/i18n', $languages, $result);
        $this->commits->save($new, [
            ...array_map(static fn (string $theme): string => 'app/design/' . $theme, $copied),
            ...array_map(static fn (string $language): string => 'app/i18n/' . $language, $spoken),
        ], 'Copy themes and translations');
        $result->setThemes($themes)->setThemeBlockers($this->unusedOverrides($new, $themes));
        $say('Deploying static content');
        $result->setDeployed($step(['setup:static-content:deploy', '-f'], 'Static content deploy'));
    }

    /**
     * @return string[] Theme folders for Commerce modules the new project does not have. Magento ignores them.
     */
    private function unusedOverrides(string $new, array $themes): array
    {
        $installed = $this->names->installed($new);
        $unused = [];
        foreach ($themes as $theme) {
            foreach (glob($new . '/app/design/' . $theme . '/Magento_*', GLOB_ONLYDIR) ?: [] as $folder) {
                if (!in_array(substr(basename($folder), strlen('Magento_')), $installed, true)) {
                    $unused[] = 'app/design/' . $theme . '/' . basename($folder);
                }
            }
        }

        return $unused;
    }

    /**
     * A Composer package can pull in modules only Adobe Commerce may run. They are never built on.
     */
    private function assertNoCommerceModules(string $new): void
    {
        $commerce = array_intersect($this->names->installed($new), array_keys($this->replacements->getReplaces()));
        if ($commerce === []) {
            return;
        }

        sort($commerce);

        throw new BuildException(
            'The new project has Adobe Commerce modules installed: ' . implode(', ', $commerce)
            . '. Remove the package that requires them (composer why magento/module-<name>).'
        );
    }

    /**
     * Code of the old store runs from here on, so connections to other machines are blocked where that can be done.
     *
     * @return string[]
     */
    private function phpCommand(string $new, callable $say): array
    {
        $command = [$this->php, '-d', 'memory_limit=-1', '-d', 'sendmail_path=/usr/bin/true'];
        $problem = $this->block->problem($new);
        if ($problem !== '') {
            $say('Outside connections are not blocked: ' . $problem . '.');

            return $command;
        }

        return $this->block->wrap($command);
    }

    /**
     * @return string[] The old project's modules, all of which are now in the new one.
     */
    private function copyOwnCode(string $old, string $new, BuildResult $result, callable $say): array
    {
        $modules = $this->copier->modules($old . '/app/code');
        $say('Copying ' . count($modules) . ' modules');
        $result->setCopied($this->copier->execute($old . '/app/code', $new . '/app/code', $modules, $result));
        $this->commits->save($new, $this->paths($result->getCopied()), 'Copy own modules');

        return $modules;
    }

    private function sortReferences(string $new, array $modules, BuildResult $result): void
    {
        $installed = $this->names->installed($new);
        $needs = [];
        $blockers = [];
        foreach ($this->needs->execute($new, $modules, $installed, $this->replacements) as $reference) {
            if ($reference->getReplacements() === []) {
                $blockers[] = $reference;
                continue;
            }

            $needs[] = $reference;
        }

        $result->setNeeds($needs)->setBlockers($blockers);
    }

    private function addReplacements(string $new, BuildResult $result, callable $say): void
    {
        $wanted = array_map(static fn (Reference $need): array => $need->getReplacements(), $result->getNeeds());
        $modules = $this->withTheirNeeds(array_merge([], ...$wanted));
        if ($modules === []) {
            return;
        }

        $say('Adding ' . count($modules) . ' replacement modules');
        $added = $this->copier->execute($this->modulesDir, $new . '/app/code', $modules, $result);
        $result->setAdded($modules);
        $this->commits->save($new, $this->paths($added), 'Add replacement modules');
    }

    /**
     * @param string[] $names Our module names.
     * @return string[] Vendor/Module folders, with everything each one needs.
     */
    private function withTheirNeeds(array $names): array
    {
        $all = [];
        while ($names !== []) {
            $name = array_shift($names);
            if (isset($all[$name])) {
                continue;
            }

            $all[$name] = 'CommerceMigration/' . $name;
            array_push($names, ...($this->replacements->getNeeds()[$name] ?? []));
        }

        ksort($all);

        return array_values($all);
    }

    /**
     * Switches on what the old project did not switch off.
     */
    private function enable(
        string $new,
        string $old,
        array $modules,
        BuildResult $result,
        callable $step,
        bool $goOn
    ): bool {
        $off = array_flip($this->names->disabled($old));
        $enabled = [];
        $disabled = [];
        foreach ($modules as $module) {
            $name = $this->names->name($new . '/app/code/' . $module);
            if ($name === '') {
                continue;
            }

            if (isset($off[$name])) {
                $disabled[] = $name;
                continue;
            }

            $enabled[] = $name;
        }

        $result->setDisabled($disabled);
        array_push($enabled, ...$this->packagesToEnable($new, $old));
        if ($goOn) {
            $enabled = $this->leaveOut($new, $enabled, $result);
        }

        if ($enabled === []) {
            return true;
        }

        $passed = $step(['module:enable', ...$enabled], 'Switching the modules on');
        if ($passed) {
            $this->commits->save($new, [self::CONFIG], 'Switch modules on');
        }

        return $passed;
    }

    /**
     * Leaves off what an earlier run switched off. Deleting the file they are kept in tries them again.
     *
     * @return string[]
     */
    private function leaveOut(string $new, array $enabled, BuildResult $result): array
    {
        $remembered = $this->switch->remembered($new);
        foreach (array_keys($remembered) as $module) {
            $this->switch->switchOff($new, $module);
        }

        $result->setSwitchedOff($remembered);

        return array_values(array_diff($enabled, array_keys($remembered)));
    }

    /**
     * @return string[] Modules installed by Composer that the old project ran and the new one does not yet.
     */
    private function packagesToEnable(string $new, string $old): array
    {
        $wanted = array_intersect($this->names->packaged($new), $this->names->enabled($old));

        return array_values(array_diff($wanted, $this->names->enabled($new)));
    }

    /**
     * @return string[]
     */
    private function paths(array $modules): array
    {
        return array_map(static fn (string $module): string => 'app/code/' . $module, $modules);
    }
}
