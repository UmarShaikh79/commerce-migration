<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;

/**
 * After the upgrade nothing kept may have gone.
 */
class UpgradeCheck
{
    /** Rows a shop owner would miss. */
    private const KEPT = [
        'catalog_product_entity',
        'catalog_category_entity',
        'cms_page',
        'cms_block',
        'customer_entity',
        'sales_order',
        'sales_invoice',
        'quote',
    ];

    /**
     * @param VerifyReaderInterface $before The restore point.
     * @param VerifyReaderInterface $after The upgraded database.
     * @param string[] $approved Tables the owner agreed to lose.
     * @return CheckResult[]
     */
    public function execute(VerifyReaderInterface $before, VerifyReaderInterface $after, array $approved): array
    {
        $present = array_flip($after->fullTables());
        $missing = [];
        $fewer = [];
        foreach ($before->fullTables() as $table) {
            if (!isset($present[$table])) {
                if (!in_array('table ' . $table, $approved, true)) {
                    $missing[] = $table . ' is gone';
                }

                continue;
            }

            if (!in_array($table, self::KEPT, true) && !str_starts_with($table, 'magento_')) {
                continue;
            }

            $expected = $before->tableHash($table, $before->columns($table))->getRows();
            $found = $after->tableHash($table, $after->columns($table))->getRows();
            if ($found < $expected) {
                $fewer[] = "$table had $expected rows and has $found";
            }
        }

        return [
            $this->result('Tables kept', 'every table of the restore point', $missing),
            $this->result('Rows kept', 'shop data and Commerce tables', $fewer),
        ];
    }

    private function result(string $name, string $summary, array $failures): CheckResult
    {
        $result = new CheckResult();
        $result->setName($name);
        $result->setSummary($summary);
        $result->setFailures($failures);

        return $result;
    }
}
