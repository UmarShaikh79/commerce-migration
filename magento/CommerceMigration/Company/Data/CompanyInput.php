<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use Magento\Framework\DataObject;

/**
 * What an administrator entered for a company.
 */
class CompanyInput extends DataObject
{
    /**
     * Zero for a new company.
     *
     * @return int
     */
    public function getCompanyId(): int
    {
        return (int) $this->getData('company_id');
    }

    /**
     * Column => value of the company table.
     *
     * @return array<string, mixed>
     */
    public function getFields(): array
    {
        return (array) $this->getData('fields');
    }

    /**
     * Email typed for the administrator.
     *
     * @return string
     */
    public function getAdministratorEmail(): string
    {
        return (string) $this->getData('administrator_email');
    }

    /**
     * Website of the administrator's account.
     *
     * @return int
     */
    public function getWebsiteId(): int
    {
        return (int) $this->getData('website_id');
    }
}
