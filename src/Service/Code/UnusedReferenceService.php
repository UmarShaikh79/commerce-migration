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
 * custom.dependency.unused: a declared Commerce module that nothing uses is taken out, without a model.
 */
class UnusedReferenceService
{
    private const RULE = 'custom.dependency.unused';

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
        $files = [];
        foreach ($assessment->getFindings() as $finding) {
            if ($finding->getRuleId() !== self::RULE) {
                continue;
            }

            foreach ((array) $finding->getLocations() as $location) {
                [$file, $line] = explode(':', $location);
                $files[$file][] = (int) $line;
            }
        }

        $done = [];
        foreach ($files as $file => $lines) {
            try {
                $before = $this->files->read($root, $file);
                $after = $this->without($file, $before, array_unique($lines));
                $this->diffWriter->execute($file, $before, $after, $patchDir);
                $done[] = 'removed ' . count(array_unique($lines)) . ' unused references from ' . $file;
            } catch (PatchException $exception) {
                $done[] = 'by hand ' . $file . ': ' . $exception->getMessage();
            }
        }

        return $done;
    }

    /**
     * Only a line that holds one whole entry and nothing else is removed.
     *
     * @throws PatchException
     */
    private function without(string $file, string $source, array $numbers): string
    {
        $json = str_ends_with($file, '.json');
        $entry = $json
            ? '#^\\s*"magento/module-[a-z0-9-]+"\\s*:\\s*"[^"]*"\\s*,?\\s*$#'
            : '#^\\s*<module\\s+name="Magento_[A-Za-z0-9]+"\\s*/>\\s*$#';
        $lines = explode("\n", $source);
        foreach ($numbers as $number) {
            if (preg_match($entry, $lines[$number - 1] ?? '') !== 1) {
                throw new PatchException('line ' . $number . ' is not a single entry');
            }

            unset($lines[$number - 1]);
        }

        $result = implode("\n", $lines);
        if (!$json) {
            if (simplexml_load_string($result) === false) {
                throw new PatchException('the XML would not parse');
            }

            return $result;
        }

        // The entry may have been the last one, which leaves a comma in front of the closing brace.
        $result = preg_replace('#,(\\s*\\})#', '$1', $result) ?? '';
        if (json_decode($result) === null) {
            throw new PatchException('the JSON would not parse');
        }

        return $result;
    }
}
