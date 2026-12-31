<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Assess\ProjectFiles;

/**
 * Points foreign keys in db_schema.xml at the column Open Source has in place of row_id. No model is asked.
 */
class SchemaReferenceService
{
    private const RULE = 'custom.schema.reference';

    /**
     * Staged tables whose key on Open Source has the same column type as row_id.
     * cms_page and cms_block are left out: their key is smaller, so the own column must change too.
     */
    private const KEYS = [
        'catalog_product_entity' => 'entity_id',
        'catalog_category_entity' => 'entity_id',
        'salesrule' => 'rule_id',
        'catalogrule' => 'rule_id',
    ];

    private ProjectFiles $files;

    private DiffWriter $diffWriter;

    public function __construct(ProjectFiles $files, DiffWriter $diffWriter)
    {
        $this->files = $files;
        $this->diffWriter = $diffWriter;
    }

    /**
     * @param string $root
     * @param Assessment $assessment
     * @param string $patchDir
     * @return string[] One line per file: what happened to it.
     */
    public function execute(string $root, Assessment $assessment, string $patchDir): array
    {
        $done = [];
        foreach ($this->schemas($assessment) as $file) {
            try {
                $done[] = $this->propose($root, $file, $patchDir);
            } catch (PatchException $exception) {
                $done[] = 'by hand ' . $file . ': ' . $exception->getMessage();
            }
        }

        return $done;
    }

    /**
     * @return string[]
     */
    private function schemas(Assessment $assessment): array
    {
        $files = [];
        foreach ($assessment->getFindings() as $finding) {
            if ($finding->getRuleId() !== self::RULE) {
                continue;
            }

            foreach ((array) $finding->getLocations() as $location) {
                $files[] = explode(':', $location)[0];
            }
        }

        return array_values(array_unique($files));
    }

    /**
     * @throws PatchException
     */
    private function propose(string $root, string $file, string $patchDir): string
    {
        $before = $this->files->read($root, $file);
        $changed = 0;
        $after = (string) preg_replace_callback(
            '#<constraint\b[^>]*>#',
            function (array $match) use (&$changed): string {
                $tag = $this->repoint($match[0]);
                $changed += (int) ($tag !== $match[0]);

                return $tag;
            },
            $before
        );

        if ($changed === 0) {
            throw new PatchException('row_id is not referenced in a way the tool changes');
        }

        if (simplexml_load_string($after) === false) {
            throw new PatchException('the XML would not parse');
        }

        $this->diffWriter->execute($file, $before, $after, $patchDir);
        $left = substr_count($after, 'row_id');
        $rest = $left === 0 ? '' : '; row_id is still written ' . $left . ' times, check by hand';

        return 'changed ' . $changed . ' references in ' . $file . $rest;
    }

    private function repoint(string $tag): string
    {
        if (preg_match('#\breferenceTable="([a-z0-9_]+)"#', $tag, $table) !== 1) {
            return $tag;
        }

        $key = self::KEYS[$table[1]] ?? null;
        if ($key === null) {
            return $tag;
        }

        return str_replace('referenceColumn="row_id"', 'referenceColumn="' . $key . '"', $tag);
    }
}
