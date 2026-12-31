<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Component;

use CommerceMigration\Data\Component\Component;

/**
 * Entries of the component list to data objects.
 */
class ComponentMapper
{
    /**
     * @param array<int, array<string, mixed>> $rows
     * @return Component[] In the order they are to be built.
     */
    public function map(array $rows): array
    {
        usort($rows, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);
        $components = [];
        foreach ($rows as $row) {
            $component = new Component();
            $component->setId((string) $row['id']);
            $component->setStatus((string) $row['status']);
            $component->setBlocker((bool) $row['go_live_blocker']);
            $component->setTables((array) $row['tables']);
            $component->setUsedWhen((array) ($row['used_when'] ?? []));
            $components[] = $component;
        }

        return $components;
    }
}
