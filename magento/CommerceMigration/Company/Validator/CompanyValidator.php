<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Validator;

use CommerceMigration\Company\Api\Data\CompanyInterface;
use CommerceMigration\Company\Model\ResourceModel\Company as CompanyResource;
use CommerceMigration\Company\Model\StatusPool;

/**
 * What must hold before a company is saved.
 */
class CompanyValidator
{
    /** @var \CommerceMigration\Company\Model\StatusPool */
    private StatusPool $statusPool;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Company */
    private CompanyResource $resource;

    /**
     * Constructor.
     *
     * @param StatusPool $statusPool
     * @param CompanyResource $resource
     */
    public function __construct(
        StatusPool $statusPool,
        CompanyResource $resource
    ) {
        $this->statusPool = $statusPool;
        $this->resource = $resource;
    }

    /**
     * Validate.
     *
     * @param CompanyInterface $company
     * @return string[] Problems; empty when the company may be saved.
     */
    public function validate(CompanyInterface $company): array
    {
        $errors = [];
        if (trim((string) $company->getCompanyName()) === '') {
            $errors[] = (string) __('The company needs a name.');
        }

        if (!$this->isAllowedStatus($company)) {
            $errors[] = (string) __('The company status is not known.');
        }

        $email = (string) $company->getCompanyEmail();
        if ($email !== '') {
            if ($this->resource->isEmailUsed($email, (int) $company->getId())) {
                $errors[] = (string) __('Another company uses this email.');
            }
        }

        return $errors;
    }

    /**
     * A company may keep a status the store has not declared; it may not be moved to one.
     *
     * @param CompanyInterface $company
     * @return bool
     */
    private function isAllowedStatus(CompanyInterface $company): bool
    {
        $status = (int) $company->getStatus();
        if ($this->statusPool->isKnown($status)) {
            return true;
        }

        return $company->getId() && $this->resource->getStoredStatus((int) $company->getId()) === $status;
    }
}
