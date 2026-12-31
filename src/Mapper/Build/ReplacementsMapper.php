<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Build;

use CommerceMigration\Data\Build\Replacements;

/**
 * Turns config/replacements.yaml into a data object.
 */
class ReplacementsMapper
{
    /**
     * @param array<string, mixed> $config
     * @return Replacements
     */
    public function fromConfig(array $config): Replacements
    {
        return (new Replacements())
            ->setReplaces((array) ($config['replaces'] ?? []))
            ->setNeeds((array) ($config['needs'] ?? []));
    }
}
