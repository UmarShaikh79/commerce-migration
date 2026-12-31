<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Mapper;

use CommerceMigration\Company\Api\Data\CompanyRecordInterface;
use CommerceMigration\Company\Api\Data\CompanyRecordInterfaceFactory;

/**
 * Between a company row and the API's company.
 */
class CompanyRecordMapper
{
    private const FIELDS = [
        'status', 'company_name', 'legal_name', 'company_email', 'vat_tax_id', 'reseller_id', 'comment', 'city',
        'country_id', 'region', 'region_id', 'postcode', 'telephone', 'customer_group_id', 'sales_representative_id',
        'super_user_id', 'reject_reason', 'rejected_at',
    ];

    /** @var CompanyRecordInterfaceFactory */
    private CompanyRecordInterfaceFactory $factory;

    /**
     * Constructor.
     *
     * @param CompanyRecordInterfaceFactory $factory
     */
    public function __construct(
        CompanyRecordInterfaceFactory $factory
    ) {
        $this->factory = $factory;
    }

    /**
     * From row.
     *
     * @param array<string,mixed> $row
     * @return CompanyRecordInterface
     */
    public function fromRow(array $row): CompanyRecordInterface
    {
        $record = $this->factory->create();
        $record->setData(array_intersect_key($row, array_flip(self::FIELDS)));
        $record->setId((int) $row['entity_id']);
        $record->setStreet(explode("\n", (string) ($row['street'] ?? '')));

        return $record;
    }

    /**
     * To columns.
     *
     * @param CompanyRecordInterface $record
     * @return array<string, mixed> Only what was sent.
     */
    public function toColumns(CompanyRecordInterface $record): array
    {
        $columns = array_intersect_key($record->getData(), array_flip(self::FIELDS));
        unset($columns['status'], $columns['super_user_id'], $columns['rejected_at']);
        if ($record->getStreet() !== null) {
            $columns['street'] = implode("\n", (array) $record->getStreet());
        }

        return $columns;
    }
}
