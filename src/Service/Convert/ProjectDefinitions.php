<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert;

use CommerceMigration\Exception\ConvertException;
use Symfony\Component\Yaml\Yaml;

/**
 * commerce.key.detect: a project's own tables that use row_id are declared by its owner, not listed in the tool.
 */
class ProjectDefinitions
{
    /**
     * @param array $entities The tool's definitions.
     * @param string $file
     * @return array
     * @throws ConvertException
     */
    public function merge(array $entities, string $file): array
    {
        if (!is_file($file)) {
            throw new ConvertException('No definitions file at ' . $file);
        }

        foreach ((array) Yaml::parseFile($file) as $entity => $own) {
            $unknown = array_diff(array_keys((array) $own), ['add_id', 'translate', 'types', 'keep']);
            if (!isset($entities[$entity]) || $unknown !== []) {
                throw new ConvertException('A definition may only hold add_id, translate, types or keep for: '
                    . implode(', ', array_keys($entities)));
            }

            $entities[$entity]['add_id'] = array_values(array_unique(
                array_merge($entities[$entity]['add_id'] ?? [], $own['add_id'] ?? [])
            ));
            $entities[$entity]['translate'] = ($entities[$entity]['translate'] ?? []) + ($own['translate'] ?? []);
            // Columns the owner says hold the entity id already.
            $entities[$entity]['keep'] = ($entities[$entity]['keep'] ?? []) + ($own['keep'] ?? []);
            foreach ($own['types'] ?? [] as $table => $types) {
                // Own product types that build on a standard one are added, never taken away.
                $entities[$entity]['types'][$table] = array_values(array_unique(
                    array_merge($entities[$entity]['types'][$table] ?? [], (array) $types)
                ));
            }

        }

        return $entities;
    }
}
