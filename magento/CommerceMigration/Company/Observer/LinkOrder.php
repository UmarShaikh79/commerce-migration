<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Observer;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Member;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * Records which company an order belongs to.
 */
class LinkOrder implements ObserverInterface
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private Member $members;

    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Account */
    private Account $accounts;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Member $members
     * @param CompanyRepositoryInterface $companies
     * @param Account $accounts
     * @param LoggerInterface $logger
     */
    public function __construct(
        Member $members,
        CompanyRepositoryInterface $companies,
        Account $accounts,
        LoggerInterface $logger
    ) {
        $this->members = $members;
        $this->companies = $companies;
        $this->accounts = $accounts;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        if (!$order) {
            return;
        }

        if (!$order->getCustomerId()) {
            return;
        }

        $member = $this->members->find((int) $order->getCustomerId());
        if ($member === null) {
            return;
        }

        if ((int) $member['company_id'] === 0) {
            return;
        }

        try {
            $company = $this->companies->get((int) $member['company_id']);
            $name = (string) $company->getCompanyName();
            $this->accounts->linkOrder((int) $order->getId(), (int) $member['company_id'], $name);
        } catch (\Exception $exception) {
            $this->logger->error('Order not linked to its company.', ['exception' => $exception]);
        }
    }
}
