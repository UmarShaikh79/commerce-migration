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
    $argv[1] . '/app/code/Acme/Cleanup/Model/Purge.php',
    'Acme\\Cleanup\\Model\\Purge',
    static function (object $subject, object $recorder): void {
        $subject->apply($recorder);
    },
    [
        'DELETE FROM catalog_product_entity_int WHERE {key} IN (SELECT {key} FROM catalog_product_entity WHERE sku LIKE \'tmp%\')'
    ],
    ['key' => 'entity_id']
);
