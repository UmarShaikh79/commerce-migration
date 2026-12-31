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

/**
 * Writes build-report.md.
 */
class BuildReportWriter
{
    private const SHOWN_PLACES = 3;

    /**
     * @param BuildResult $result
     * @param string $folder
     * @return string The file written.
     */
    public function execute(BuildResult $result, string $folder): string
    {
        if (!is_dir($folder)) {
            mkdir($folder, 0700, true);
        }

        $lines = ['# Build report', '', $this->verdict($result)];
        $off = $result->getSwitchedOff();
        $this->section($lines, 'Switched off to get further: each one blocks go-live', array_map(
            static fn (string $module, string $why): string => $module . ': ' . $why,
            array_keys($off),
            $off
        ));
        $this->section($lines, 'Fixed: read each commit before use', $result->getFixed());
        $this->section($lines, 'Waiting for you', array_values(array_filter([$result->getUnfixed()])));
        $this->section($lines, 'Class names changed to ours: check the behaviour', $result->getRenamed());
        $this->section($lines, 'Themes copied', $result->getThemes());
        $this->section($lines, 'Theme folders that no longer apply', $result->getThemeBlockers());
        $this->section($lines, 'Modules copied', $result->getCopied());
        $this->section($lines, 'Replacement modules added', $result->getAdded());
        $this->section($lines, 'Left switched off, as in the old project', $result->getDisabled());
        $this->section($lines, 'Files left out', $result->getSkipped());
        $this->section($lines, 'Covered by our modules, names not changed yet', $this->describe($result->getNeeds()));
        $this->section($lines, 'Blockers: no module of ours', $this->describe($result->getBlockers()));
        $this->section($lines, 'Classes the new project does not have', $this->describe($result->getMissingClasses()));
        if ($result->getOutput() !== '') {
            array_push($lines, '', '## Where it stopped', '', '```', $result->getOutput(), '```');
        }

        $file = $folder . '/build-report.md';
        file_put_contents($file, implode("\n", $lines) . "\n");

        return $file;
    }

    /**
     * @param BuildResult $result
     * @return string
     */
    public function verdict(BuildResult $result): string
    {
        if ($result->getStoppedAt() !== '') {
            return 'Stopped at: ' . $result->getStoppedAt() . '.';
        }

        $off = count($result->getSwitchedOff());
        $with = $off === 0 ? '.' : ' with ' . $off . ' modules switched off. The store is not complete without them.';
        if ($result->getDeployed()) {
            return 'Compile and static content deploy passed' . $with;
        }

        return ($result->getCompiled() ? 'Compile passed' : 'Compile was not run') . $with;
    }

    private function section(array &$lines, string $title, array $items): void
    {
        if ($items === []) {
            return;
        }

        array_push($lines, '', '## ' . $title . ' (' . count($items) . ')', '');
        foreach ($items as $item) {
            $lines[] = '- ' . $item;
        }
    }

    /**
     * @param Reference[] $references
     * @return string[]
     */
    private function describe(array $references): array
    {
        return array_map(function (Reference $reference): string {
            $places = $reference->getLocations();
            $ours = $reference->getReplacements();
            $with = $ours === [] ? '' : ' -> ' . implode(', ', $ours);
            $rest = count($places) - self::SHOWN_PLACES;
            $more = $rest > 0 ? ' and ' . $rest . ' more' : '';
            $shown = implode(', ', array_slice($places, 0, self::SHOWN_PLACES));

            return $reference->getName() . $with . ': ' . $shown . $more;
        }, $references);
    }
}
