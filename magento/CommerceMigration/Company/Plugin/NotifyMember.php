<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Model\ResourceModel\Company;
use CommerceMigration\Company\Service\Mailer;
use CommerceMigration\Company\Service\MemberService;

/**
 * Tells a customer they were added to a company.
 */
class NotifyMember
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Company */
    private Company $companies;

    /** @var \CommerceMigration\Company\Service\Mailer */
    private Mailer $mailer;

    /**
     * Constructor.
     *
     * @param Company $companies
     * @param Mailer $mailer
     */
    public function __construct(
        Company $companies,
        Mailer $mailer
    ) {
        $this->companies = $companies;
        $this->mailer = $mailer;
    }

    /**
     * Runs after add().
     *
     * @param MemberService $subject
     * @param mixed $result
     * @param int $customerId
     * @param int $companyId
     * @return mixed
     */
    public function afterAdd(MemberService $subject, $result, int $customerId, int $companyId)
    {
        $values = ['company' => $this->companies->getName($companyId)];
        $this->mailer->send('commerce_company_member', $customerId, $values);

        return $result;
    }
}
