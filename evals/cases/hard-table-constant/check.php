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
    $argv[1] . '/app/code/Acme/Trees/Model/Branch.php',
    'Acme\\Trees\\Model\\Branch',
    static function (object $subject, object $recorder): void {
        $subject->apply($recorder, 5);
    },
    ['main', 'catalog_category_entity', 'main.{key} = ?'],
    ['key' => 'entity_id']
);
