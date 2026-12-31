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

require $argv[1] . '/app/code/Acme/Reports/Model/AbstractReport.php';

\CommerceMigration\Evals\Check\expectWords(
    $argv[1] . '/app/code/Acme/Reports/Model/StockReport.php',
    'Acme\\Reports\\Model\\StockReport',
    static function (object $subject, object $recorder): void {
        $subject->apply($recorder, 5);
    },
    ['e', 'catalog_product_entity', 'e.{key} = ?'],
    ['key' => 'entity_id']
);
