<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Store;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\Exception\VerifyException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Own and third-party code a person has decided to go without. Only missing classes and extensions can be
 * accepted: a difference in the data never can.
 */
class AcceptedGaps
{
    public const CLASSES = 'Classes in data';
    public const EXTENSIONS = 'Extensions';
    public const CLASS_GONE = ' does not exist';
    public const EXTENSION_GONE = ' is not in the project';
    private const TEMPLATE = 'accept-template.yaml';
    private const LAYERS = [
        'classes' => [self::CLASSES, self::CLASS_GONE],
        'extensions' => [self::EXTENSIONS, self::EXTENSION_GONE],
    ];

    /**
     * @param string $file Empty when nothing is accepted.
     * @return array<string, string> Failure => who accepted it and why, after the failure's own words.
     * @throws VerifyException
     */
    public function load(string $file): array
    {
        if ($file === '') {
            return [];
        }

        if (!is_file($file)) {
            throw new VerifyException('Acceptance file not found: ' . $file);
        }

        try {
            $groups = Yaml::parseFile($file)['accepted'] ?? null;
        } catch (ParseException $exception) {
            throw new VerifyException('The acceptance file is not valid YAML: ' . $exception->getMessage());
        }

        if (!is_array($groups)) {
            throw new VerifyException('The acceptance file needs a list under accepted.');
        }

        $accepted = [];
        foreach ($groups as $group) {
            $accepted += $this->group((array) $group);
        }

        return $accepted;
    }

    /**
     * @param CheckResult[] $results
     * @param array<string, string> $accepted From load().
     * @return CheckResult[]
     */
    public function apply(array $results, array $accepted): array
    {
        foreach ($results as $result) {
            $kept = array_intersect_key($accepted, array_flip($result->getFailures()));
            if ($kept === []) {
                continue;
            }

            $result->setFailures(array_values(array_diff($result->getFailures(), array_keys($kept))));
            $lines = [];
            foreach ($kept as $failure => $who) {
                $lines[] = $failure . '; ' . $who;
            }

            $result->setAccepted($lines);
        }

        return $results;
    }

    /**
     * Writes what is still missing as a file a person can fill in.
     *
     * @param CheckResult[] $results
     * @param string $outputDir
     * @return string Path of the file, or empty when nothing of this kind is missing.
     */
    public function writeTemplate(array $results, string $outputDir): string
    {
        $group = ['by' => '', 'reason' => ''];
        foreach (self::LAYERS as $key => [$layer, $ending]) {
            $names = $this->missing($results, $layer, $ending);
            if ($names !== []) {
                $group[$key] = $names;
            }
        }

        if (count($group) === 2) {
            return '';
        }

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0700, true);
        }

        $file = $outputDir . '/' . self::TEMPLATE;
        $notes = "# Give your name under by and why under reason, and delete what you do not accept.\n";
        file_put_contents($file, $notes . Yaml::dump(['accepted' => [$group]], 4, 4));

        return $file;
    }

    private function group(array $group): array
    {
        $unknown = array_diff(array_keys($group), ['by', 'reason', ...array_keys(self::LAYERS)]);
        if ($unknown !== []) {
            throw new VerifyException('The acceptance file has unknown entries: ' . implode(', ', $unknown));
        }

        $by = trim((string) ($group['by'] ?? ''));
        if ($by === '') {
            throw new VerifyException('Say who accepted the missing code (by).');
        }

        $reason = trim((string) ($group['reason'] ?? ''));
        if ($reason === '') {
            throw new VerifyException('Say why the missing code was accepted (reason).');
        }

        $accepted = [];
        foreach (self::LAYERS as $key => [, $ending]) {
            foreach ((array) ($group[$key] ?? []) as $name) {
                $accepted[$name . $ending] = "accepted by $by: $reason";
            }
        }

        return $accepted;
    }

    private function missing(array $results, string $layer, string $ending): array
    {
        $names = [];
        foreach ($results as $result) {
            if ($result->getName() !== $layer) {
                continue;
            }

            foreach ($result->getFailures() as $failure) {
                $names[] = substr($failure, 0, -strlen($ending));
            }
        }

        return array_values(array_unique($names));
    }
}
