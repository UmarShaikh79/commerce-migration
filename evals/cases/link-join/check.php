<?php
/**
 * Checks one eval case by running the patched code.
 *
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

require __DIR__ . '/../../lib/stubs.php';

\CommerceMigration\Evals\Check\expectWords(
    $argv[1] . '/app/code/Acme/Labels/Model/NameJoin.php',
    'Acme\\Labels\\Model\\NameJoin',
    static function (object $subject, object $recorder): void {
        $subject->apply($recorder);
    },
    ['e', 'catalog_product_entity', 'v', 'catalog_product_entity_varchar', 'v.{key} = e.{key}', 'value'],
    ['key' => 'entity_id']
);
