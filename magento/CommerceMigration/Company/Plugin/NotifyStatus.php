<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Service\PeopleNotice;
use CommerceMigration\Company\Model\ResourceModel\Company;
use CommerceMigration\Company\Model\StatusPool;
use CommerceMigration\Company\Service\Mailer;
use Magento\Framework\Model\AbstractModel;

/**
 * Tells the company administrator when the status changes.
 */
class NotifyStatus
{
    /** @var \CommerceMigration\Company\Model\StatusPool */
    private StatusPool $statuses;

    /** @var \CommerceMigration\Company\Service\Mailer */
    private Mailer $mailer;

    /** @var PeopleNotice */
    private PeopleNotice $people;

    /**
     * Constructor.
     *
     * @param StatusPool $statuses
     * @param Mailer $mailer
     * @param PeopleNotice $people
     */
    public function __construct(
        StatusPool $statuses,
        Mailer $mailer,
        PeopleNotice $people
    ) {
        $this->statuses = $statuses;
        $this->mailer = $mailer;
        $this->people = $people;
    }

    /**
     * Runs after updateMany().
     *
     * @param Company $subject
     * @param mixed $result
     * @param int[] $companyIds
     * @param array<string,mixed> $values
     * @return mixed
     */
    public function afterUpdateMany(Company $subject, $result, array $companyIds, array $values)
    {
        if (!isset($values['status'])) {
            return $result;
        }

        foreach ($companyIds as $companyId) {
            $this->notify($subject, (int) $companyId, (int) $values['status']);
        }

        return $result;
    }

    /**
     * Runs around save().
     *
     * @param Company $subject
     * @param callable $proceed
     * @param AbstractModel $company
     * @return mixed
     */
    public function aroundSave(Company $subject, callable $proceed, AbstractModel $company)
    {
        $changed = $company->getId() && $company->dataHasChangedFor('status');
        $representative = $company->dataHasChangedFor('sales_representative_id')
            ? (int) $company->getData('sales_representative_id')
            : 0;
        $former = $company->getId() && $company->dataHasChangedFor('super_user_id')
            ? $subject->getAdministratorId((int) $company->getId())
            : 0;
        $assigned = $company->dataHasChangedFor('super_user_id') ? (int) $company->getData('super_user_id') : 0;
        $result = $proceed($company);
        $this->people->administrator((string) $company->getData('company_name'), $former, $assigned);
        $this->people->representative($company, $representative);
        if ($changed) {
            $this->notify($subject, (int) $company->getId(), (int) $company->getData('status'));
        }

        return $result;
    }

    /**
     * Notify the notify status.
     *
     * @param Company $resource
     * @param int $companyId
     * @param int $status
     * @return void
     */
    private function notify(Company $resource, int $companyId, int $status): void
    {
        $administrator = $resource->getAdministratorId($companyId);
        if ($administrator === 0) {
            return;
        }

        $this->mailer->send('commerce_company_status', $administrator, [
            'company' => $resource->getName($companyId),
            'status' => $this->statuses->getLabels()[$status] ?? (string) $status,
        ]);
    }
}
