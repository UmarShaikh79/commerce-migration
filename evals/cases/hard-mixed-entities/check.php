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
    $argv[1] . '/app/code/Acme/Sorting/Model/Order.php',
    'Acme\\Sorting\\Model\\Order',
    static function (object $subject, object $recorder): void {
        $subject->products($recorder);
        $subject->pages($recorder);
        $subject->rules($recorder);
    },
    ['e', 'catalog_product_entity', 'e.{product}', 'c', 'cms_page', 'c.{page}', 'r', 'salesrule', 'r.{rule}'],
    ['product' => 'entity_id', 'page' => 'page_id', 'rule' => 'rule_id']
);
