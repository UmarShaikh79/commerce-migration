<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model;

use CommerceMigration\Company\Api\Data\CompanyInterface;
use CommerceMigration\Company\Model\ResourceModel\Company as CompanyResource;
use Magento\Framework\Model\AbstractModel;

/**
 * A row of the company table. Columns a project added are kept and can be read with getData.
 */
class Company extends AbstractModel implements CompanyInterface
{
    /**
     * Construct.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(CompanyResource::class);
    }

    /**
     * @inheritdoc
     */
    public function getStatus(): ?int
    {
        $value = $this->getData(self::STATUS);

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setStatus(int $value): CompanyInterface
    {
        return $this->setData(self::STATUS, $value);
    }

    /**
     * @inheritdoc
     */
    public function getCompanyName(): ?string
    {
        $value = $this->getData(self::COMPANY_NAME);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCompanyName(string $value): CompanyInterface
    {
        return $this->setData(self::COMPANY_NAME, $value);
    }

    /**
     * @inheritdoc
     */
    public function getLegalName(): ?string
    {
        $value = $this->getData(self::LEGAL_NAME);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setLegalName(string $value): CompanyInterface
    {
        return $this->setData(self::LEGAL_NAME, $value);
    }

    /**
     * @inheritdoc
     */
    public function getCompanyEmail(): ?string
    {
        $value = $this->getData(self::COMPANY_EMAIL);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCompanyEmail(string $value): CompanyInterface
    {
        return $this->setData(self::COMPANY_EMAIL, $value);
    }

    /**
     * @inheritdoc
     */
    public function getCustomerGroupId(): ?int
    {
        $value = $this->getData(self::CUSTOMER_GROUP_ID);

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCustomerGroupId(int $value): CompanyInterface
    {
        return $this->setData(self::CUSTOMER_GROUP_ID, $value);
    }

    /**
     * @inheritdoc
     */
    public function getSalesRepresentativeId(): ?int
    {
        $value = $this->getData(self::SALES_REPRESENTATIVE_ID);

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setSalesRepresentativeId(int $value): CompanyInterface
    {
        return $this->setData(self::SALES_REPRESENTATIVE_ID, $value);
    }

    /**
     * @inheritdoc
     */
    public function getAdministratorId(): ?int
    {
        $value = $this->getData(self::SUPER_USER_ID);

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setAdministratorId(int $value): CompanyInterface
    {
        return $this->setData(self::SUPER_USER_ID, $value);
    }
}
