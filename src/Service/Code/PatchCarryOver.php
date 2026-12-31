<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\Service\Assess\ProjectFiles;

/**
 * Says what happens to each patch of the old project. Only Composer patches of third-party packages that stay
 * are carried into the proposal; everything else is dropped or left for a developer.
 */
class PatchCarryOver
{
    private const KEPT_RULE = 'security.patch.vendor';
    private const VERDICTS = [
        'security.patch.commerce' => 'dropped: changes only Commerce or B2B code',
        'security.patch.cloud' => 'dropped: a Cloud patch',
        'security.patch.own' => 'nothing to copy: the change is in app/ already',
        'security.patch.vendor' => 'not copied: use a fixed version of the extension, or add it as a Composer patch',
        'security.patch.unknown' => 'not copied: find out what it is for first',
    ];

    private ProjectFiles $files;

    /**
     * @param ProjectFiles $files
     */
    public function __construct(ProjectFiles $files)
    {
        $this->files = $files;
    }

    /**
     * @param string $root The old project.
     * @param array $old Its composer.json.
     * @param Assessment $assessment
     * @param string[] $removed Packages that do not come along.
     * @return array{patches: array<string, array<string, mixed>>, report: string[]}
     */
    public function execute(string $root, array $old, Assessment $assessment, array $removed): array
    {
        $rules = $this->rules($assessment);
        $kept = [];
        $report = [];
        foreach ($this->declared($root, $old) as $package => $entries) {
            foreach ($entries as $description => $location) {
                $source = $package . ': ' . $description;
                $rule = $rules[$source] ?? 'security.patch.unknown';
                unset($rules[$source]);
                if (!$this->isKept($rule, (string) $package, $removed)) {
                    $report[] = $source . ': ' . $this->verdict($rule);
                    continue;
                }

                $kept[$package][$description] = $location;
                $report[] = $source . ': kept; copy ' . $this->location($location)
                    . ' into the new project, where composer install proves it applies';
            }
        }

        foreach ($rules as $source => $rule) {
            $report[] = $source . ': ' . $this->verdict($rule);
        }

        return ['patches' => $kept, 'report' => $report];
    }

    private function isKept(string $rule, string $package, array $removed): bool
    {
        if ($rule !== self::KEPT_RULE) {
            return false;
        }

        return !in_array($package, $removed, true);
    }

    private function verdict(string $rule): string
    {
        return self::VERDICTS[$rule] ?? self::VERDICTS['security.patch.unknown'];
    }

    private function location(mixed $location): string
    {
        return is_string($location) ? $location : 'its file';
    }

    private function rules(Assessment $assessment): array
    {
        $rules = [];
        foreach ($assessment->getFindings() as $finding) {
            if (str_starts_with($finding->getRuleId(), 'security.patch.')) {
                $rules[$finding->getSubject()] = $finding->getRuleId();
            }
        }

        return $rules;
    }

    private function declared(string $root, array $old): array
    {
        $declared = (array) ($old['extra']['patches'] ?? []);
        $file = (string) ($old['extra']['patches-file'] ?? '');
        if ($file === '') {
            return $declared;
        }

        $fromFile = $this->files->readJson($root, $file);

        return array_merge_recursive($declared, (array) ($fromFile['patches'] ?? []));
    }
}
