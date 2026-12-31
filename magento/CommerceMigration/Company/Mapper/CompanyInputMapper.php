<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Mapper;

use CommerceMigration\Company\Data\CompanyInput;
use CommerceMigration\Company\Data\CompanyInputFactory;

/**
 * Turns the posted form into a CompanyInput. Only known columns pass.
 */
class CompanyInputMapper
{
    private const TEXT = [
        'company_name', 'legal_name', 'company_email', 'vat_tax_id', 'reseller_id', 'comment', 'street', 'city',
        'country_id', 'region', 'postcode', 'telephone', 'reject_reason',
    ];

    private const NUMBERS = ['status', 'region_id', 'customer_group_id', 'sales_representative_id'];

    /** @var \CommerceMigration\Company\Data\CompanyInputFactory */
    private CompanyInputFactory $inputFactory;

    /**
     * Constructor.
     *
     * @param CompanyInputFactory $inputFactory
     */
    public function __construct(
        CompanyInputFactory $inputFactory
    ) {
        $this->inputFactory = $inputFactory;
    }

    /**
     * Map.
     *
     * @param array $post
     * @return CompanyInput
     */
    public function map(array $post): CompanyInput
    {
        $input = $this->inputFactory->create();
        $input->setData('company_id', (int) ($post['entity_id'] ?? 0));
        $input->setData('fields', $this->fields($post));
        $input->setData('administrator_email', trim((string) ($post['administrator_email'] ?? '')));
        $input->setData('website_id', (int) ($post['website_id'] ?? 0));

        return $input;
    }

    /**
     * Fields that were posted; an empty value clears the column.
     *
     * @param array $post
     * @return array<string, mixed>
     */
    private function fields(array $post): array
    {
        $fields = [];
        foreach (self::TEXT as $name) {
            if (!array_key_exists($name, $post)) {
                continue;
            }

            $value = is_array($post[$name]) ? implode("\n", $post[$name]) : (string) $post[$name];
            $fields[$name] = trim($value) === '' ? null : trim($value);
        }

        foreach (self::NUMBERS as $name) {
            if (!array_key_exists($name, $post)) {
                continue;
            }

            $fields[$name] = $post[$name] === '' || $post[$name] === null ? null : (int) $post[$name];
        }

        return $fields;
    }
}
