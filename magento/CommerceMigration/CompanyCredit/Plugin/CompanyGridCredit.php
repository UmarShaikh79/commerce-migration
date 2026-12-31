<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\Company\Model\ResourceModel\Company\Grid\Collection;

/**
 * Adds the balance, limit and currency to the company list.
 */
class CompanyGridCredit
{
    private const ALIAS = 'company_credit_grid';

    /**
     * Before the rows are read.
     *
     * @param Collection $subject
     * @param bool $printQuery
     * @param bool $logQuery
     * @return array
     */
    public function beforeLoad(Collection $subject, $printQuery = false, $logQuery = false): array
    {
        if (!$subject->isLoaded()) {
            $this->join($subject);
        }

        return [$printQuery, $logQuery];
    }

    /**
     * Before the rows are counted, so that a filter on these columns works.
     *
     * @param Collection $subject
     * @return void
     */
    public function beforeGetSelectCountSql(Collection $subject): void
    {
        $this->join($subject);
    }

    /**
     * Join the account once.
     *
     * @param Collection $collection
     * @return void
     */
    private function join(Collection $collection): void
    {
        $from = $collection->getSelect()->getPart(\Magento\Framework\DB\Select::FROM);
        if (isset($from[self::ALIAS])) {
            return;
        }

        $collection->getSelect()->joinLeft(
            [self::ALIAS => $collection->getTable('company_credit')],
            self::ALIAS . '.company_id = main_table.entity_id',
            ['balance', 'credit_limit', 'currency_code']
        );
    }
}
