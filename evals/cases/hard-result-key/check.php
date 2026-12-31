<?php
/**
 * Checks one eval case by running the patched code.
 *
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

use CommerceMigration\Evals\Check\Recorder;
use Magento\Framework\EntityManager\MetadataPool;

require __DIR__ . '/../../lib/stubs.php';
require $argv[1] . '/app/code/Acme/Feed/Model/Export.php';

// The query and the code that reads its rows must use the same column on both editions.
foreach (['row_id' => true, 'entity_id' => false] as $key => $commerce) {
    MetadataPool::$commerce = $commerce;
    $rows = new class ($key) extends Recorder {
        public function __construct(private string $key)
        {
        }

        public function fetchAll(object $select): array
        {
            return [[$this->key => 7, 'sku' => 'A']];
        }
    };
    $select = new Recorder();
    $export = \CommerceMigration\Evals\Check\build('Acme\Feed\Model\Export', $select);
    $result = $export->ids($rows, $select);
    $wanted = ['catalog_product_entity', $key, 'sku'];
    if ($result !== ['A' => 7]) {
        echo 'With ' . $key . ' the result was ' . json_encode($result);
        exit(1);
    }

    if ($select->words !== $wanted) {
        echo 'With ' . $key . ' the query named ' . json_encode($select->words);
        exit(1);
    }
}
