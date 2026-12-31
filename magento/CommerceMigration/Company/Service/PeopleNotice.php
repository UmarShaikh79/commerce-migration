<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use Magento\Framework\Model\AbstractModel;
use Magento\User\Model\UserFactory;

/**
 * Tells the administrator of a company when the people around it change.
 */
class PeopleNotice
{
    /** @var Mailer */
    private Mailer $mailer;

    /** @var UserFactory */
    private UserFactory $users;

    /**
     * Constructor.
     *
     * @param Mailer $mailer
     * @param UserFactory $users
     */
    public function __construct(
        Mailer $mailer,
        UserFactory $users
    ) {
        $this->mailer = $mailer;
        $this->users = $users;
    }

    /**
     * Administrator the people notice.
     *
     * @param string $company
     * @param int $former 0 when there was none.
     * @param int $assigned 0 when the administrator did not change.
     * @return void
     */
    public function administrator(string $company, int $former, int $assigned): void
    {
        if ($assigned === 0) {
            return;
        }

        if ($assigned === $former) {
            return;
        }

        $this->mailer->send('commerce_company_admin_assigned', $assigned, ['company' => $company]);
        if ($former !== 0) {
            $this->mailer->send('commerce_company_admin_removed', $former, ['company' => $company]);
        }
    }

    /**
     * Representative the people notice.
     *
     * @param AbstractModel $company
     * @param int $userId The new sales representative; 0 when unchanged.
     * @return void
     */
    public function representative(AbstractModel $company, int $userId): void
    {
        $administrator = (int) $company->getData('super_user_id');
        if ($userId === 0) {
            return;
        }

        if ($administrator === 0) {
            return;
        }

        $user = $this->users->create()->load($userId);
        if (!$user->getId()) {
            return;
        }

        $this->mailer->send('commerce_company_representative', $administrator, [
            'company' => (string) $company->getData('company_name'),
            'representative' => trim($user->getFirstName() . ' ' . $user->getLastName()),
            'representative_email' => (string) $user->getEmail(),
        ]);
    }
}
