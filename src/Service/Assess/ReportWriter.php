<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\Mapper\Assess\FindingRowMapper;
use CommerceMigration\Service\OutputGuard;

/**
 * Writes report.md and report.json to a run folder outside the project.
 */
class ReportWriter
{
    private const SHOWN_LOCATIONS = 3;

    private const NOT_CHECKED = [
        'Settings and integrations, and which module provides each payment or shipping method',
        'Whether third-party extensions support Magento 2.4.9 (needs Composer)',
        'Whether a patch to Open Source code is already in 2.4.9',
        'Own code installed as local packages, and Test folders',
        'Composer "replace" entries and Cloud packages enabled in config.php',
    ];

    /** @var \CommerceMigration\Service\Assess\RuleCatalogue */
    private RuleCatalogue $catalogue;

    /** @var \CommerceMigration\Mapper\Assess\FindingRowMapper */
    private FindingRowMapper $rowMapper;

    /** @var \CommerceMigration\Service\OutputGuard */
    private OutputGuard $outputGuard;

    public function __construct(RuleCatalogue $catalogue, FindingRowMapper $rowMapper, OutputGuard $outputGuard)
    {
        $this->outputGuard = $outputGuard;
        $this->catalogue = $catalogue;
        $this->rowMapper = $rowMapper;
    }

    /**
     * @param Assessment $assessment
     * @param string $projectPath
     * @param string $outputDir
     * @return string Path of the readable report.
     */
    public function execute(Assessment $assessment, string $projectPath, string $outputDir): string
    {
        $this->outputGuard->prepare($projectPath, $outputDir);

        $rows = array_map([$this->rowMapper, 'map'], $assessment->getFindings());
        $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        file_put_contents($outputDir . '/report.json', $json . "\n");
        file_put_contents($outputDir . '/report.md', $this->markdown($assessment));

        return $outputDir . '/report.md';
    }

    private function markdown(Assessment $assessment): string
    {
        $grouped = [];
        foreach ($assessment->getFindings() as $finding) {
            $grouped[$finding->getRuleId()][] = $finding;
        }

        ksort($grouped);
        $lines = ['# Assessment', '', '## Not checked'];
        if ($assessment->getUsage() === null) {
            $lines[] = '- The database: run again with --db';
        }

        foreach (self::NOT_CHECKED as $item) {
            $lines[] = '- ' . $item;
        }

        array_push($lines, '', '## Summary', '', '| Rule | Class | Findings | Meaning |', '|---|---|---|---|');
        foreach ($grouped as $ruleId => $findings) {
            $rule = $this->catalogue->get($ruleId);
            $cells = [$ruleId, $rule->getFindingClass(), count($findings), $rule->getDescription()];
            $lines[] = '| ' . implode(' | ', $cells) . ' |';
        }

        foreach ($grouped as $ruleId => $findings) {
            array_push($lines, '', '## ' . $ruleId, '');
            foreach ($findings as $finding) {
                $lines[] = $this->line($finding);
            }
        }

        array_push($lines, '', '## Third-party extensions, not checked', '');
        foreach ($assessment->getUncheckedPackages() as $package) {
            $lines[] = '- ' . $package->getName() . ' ' . $package->getVersion();
        }

        if ($assessment->getUsage() !== null) {
            array_push($lines, '', 'A table with rows may hold only install defaults; check before treating it as used.');
        }

        $section = '';
        foreach ($assessment->getUsage() ?? [] as $item) {
            if ($item->getSection() !== $section) {
                $section = $item->getSection();
                array_push($lines, '', '## ' . $section, '');
            }

            $lines[] = '- ' . $item->getName() . ': ' . $item->getValue();
        }

        return implode("\n", $lines) . "\n";
    }

    private function line(AssessFinding $finding): string
    {
        $line = '- ' . $finding->getSubject();
        if ($finding->getDetail() !== '') {
            $line .= ': ' . $finding->getDetail();
        }

        $locations = $finding->getLocations();
        if ($locations === []) {
            return $line;
        }

        $shown = implode(', ', array_slice($locations, 0, self::SHOWN_LOCATIONS));

        return $line . ' (' . count($locations) . ' places, such as ' . $shown . ')';
    }
}
