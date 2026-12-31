<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Data\Code\ComposerProposal;
use CommerceMigration\Data\Code\PatchProposal;

/**
 * Writes the proposed composer.json and the report of the code stage.
 */
class CodeReportWriter
{
    /**
     * @param ComposerProposal $composer
     * @param PatchProposal[]|null $patches Null when the model was not asked.
     * @param string $outputDir
     * @return string Path of the report.
     */
    public function execute(
        ComposerProposal $composer,
        ?array $patches,
        string $outputDir,
        array $unused = [],
        array $schema = [],
        array $themes = []
    ): string {
        file_put_contents($outputDir . '/composer.proposed.json', $composer->getJson());

        $lines = ['# Code stage: proposals only', '', 'Nothing in the project was changed.'];
        $lines[] = 'The patches use the link field, so they are meant to work on Commerce and on Open Source.';
        $lines[] = 'They change what a class depends on: run setup:di:compile after applying them.';
        $lines[] = 'A patch that passes the checks can still be wrong: review and test each one.';
        $this->section($lines, 'composer.json: left out', $composer->getRemoved());
        $this->section($lines, 'composer.json: versions still to be resolved for 2.4.9', $composer->getToResolve());
        $this->section($lines, 'composer.json: needs a decision, not included', $composer->getUndecided());
        $this->section($lines, 'composer.json: not carried over', $composer->getLeftOut());
        $this->section($lines, 'Old patches: what happens to each', (array) $composer->getPatches());
        $this->section($lines, 'Patches', $this->patchLines($patches));
        $this->section($lines, 'Files held back in patches-held: finish these by hand', $this->partly((array) $patches));
        $this->section($lines, 'Unused Commerce references', $unused);
        $this->section($lines, 'Foreign keys on row_id', $schema);
        $this->section($lines, 'Theme overrides of Commerce templates', $themes);
        file_put_contents($outputDir . '/code-report.md', implode("\n", $lines) . "\n");

        return $outputDir . '/code-report.md';
    }

    /**
     * @param string[] $lines
     * @param string[] $items
     */
    private function section(array &$lines, string $title, array $items): void
    {
        array_push($lines, '', '## ' . $title, '');
        foreach ($items as $item) {
            $lines[] = '- ' . $item;
        }

        if ($items === []) {
            $lines[] = 'Nothing.';
        }
    }

    private function partly(array $patches): array
    {
        $done = [];
        $open = [];
        foreach ($patches as $patch) {
            if ($patch->getStatus() === 'proposed') {
                $done[$patch->getFile()] = true;
                continue;
            }

            $open[$patch->getFile()] = ($open[$patch->getFile()] ?? 0) + 1;
        }

        $lines = [];
        foreach (array_intersect_key($open, $done) as $file => $count) {
            $lines[] = $file . ': ' . $count . ' places still need a person';
        }

        return $lines;
    }

    /**
     * @param PatchProposal[]|null $patches
     * @return string[]
     */
    private function patchLines(?array $patches): array
    {
        if ($patches === null) {
            return ['Not requested: run with --patches.'];
        }

        $lines = [];
        foreach ($patches as $patch) {
            $lines[] = sprintf(
                '%s %s:%d-%d %s (model %s, prompt %s)',
                $patch->getStatus(),
                $patch->getFile(),
                $patch->getStartLine(),
                $patch->getEndLine(),
                str_replace("\n", ' ', (string) $patch->getNote()),
                $patch->getModel(),
                substr((string) $patch->getPromptHash(), 0, 12)
            );
        }

        return $lines;
    }
}
