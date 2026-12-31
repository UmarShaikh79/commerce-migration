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
    $argv[1] . '/app/code/Acme/Summary/Model/Totals.php',
    'Acme\\Summary\\Model\\Totals',
    static function (object $subject, object $recorder): void {
        $subject->apply($recorder, [1]);
        $subject->count($recorder);
    },
    [
        'e',
        'catalog_product_entity',
        'e.{key} IN (?)',
        'e.sku',
        'e.{key}',
        'p',
        'catalog_product_entity',
        'total',
        'COUNT(DISTINCT p.{key})'
    ],
    ['key' => 'entity_id']
);
