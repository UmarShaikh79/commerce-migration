<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Evals;

use RuntimeException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads the cases from their folders.
 */
final class CaseLoader
{
    /**
     * @param string $casesDir
     * @param string[] $filters Name starts; none means every case.
     * @return EvalCase[]
     */
    public function load(string $casesDir, array $filters): array
    {
        $cases = [];
        foreach (glob($casesDir . '/*', GLOB_ONLYDIR) ?: [] as $folder) {
            $name = basename($folder);
            if (!$this->isWanted($name, $filters)) {
                continue;
            }

            $row = Yaml::parseFile($folder . '/case.yaml');
            $expect = (string) ($row['expect'] ?? '');
            if (!in_array($expect, [EvalCase::PROPOSED, EvalCase::FOR_A_PERSON], true)) {
                throw new RuntimeException($name . ': unknown "expect" value.');
            }

            $cases[] = new EvalCase($name, $folder, $expect, (array) ($row['answers'] ?? []));
        }

        return $cases;
    }

    /**
     * @param string[] $filters
     */
    private function isWanted(string $name, array $filters): bool
    {
        if ($filters === []) {
            return true;
        }

        foreach ($filters as $filter) {
            if (str_starts_with($name, $filter)) {
                return true;
            }
        }

        return false;
    }
}
