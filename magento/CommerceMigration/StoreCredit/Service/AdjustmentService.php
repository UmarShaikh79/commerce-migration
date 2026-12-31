<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Service;

use CommerceMigration\StoreCredit\Exception\BalanceException;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * An administrator adds or removes credit of a customer found by email.
 */
class AdjustmentService
{
    /** @var \Magento\Customer\Api\CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customerRepository;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \CommerceMigration\StoreCredit\Service\BalanceService */
    private BalanceService $balanceService;

    /**
     * Constructor.
     *
     * @param CustomerRepositoryInterface $customerRepository
     * @param StoreManagerInterface $storeManager
     * @param BalanceService $balanceService
     */
    public function __construct(
        CustomerRepositoryInterface $customerRepository,
        StoreManagerInterface $storeManager,
        BalanceService $balanceService
    ) {
        $this->customerRepository = $customerRepository;
        $this->storeManager = $storeManager;
        $this->balanceService = $balanceService;
    }

    /**
     * Adjust.
     *
     * @param string $email
     * @param int $websiteId
     * @param string $amount As typed: a negative number takes credit away.
     * @param string $comment
     * @return void
     * @throws BalanceException
     */
    public function adjust(string $email, int $websiteId, string $amount, string $comment): void
    {
        if (!is_numeric($amount)) {
            throw new BalanceException(__('Enter an amount other than zero, such as 25 or -10.'));
        }

        if ((float) $amount === 0.0) {
            throw new BalanceException(__('Enter an amount other than zero, such as 25 or -10.'));
        }

        if (abs((float) $amount) > 1000000) {
            throw new BalanceException(__('Enter an amount other than zero, such as 25 or -10.'));
        }

        $website = $this->storeManager->getWebsite($websiteId);
        if ((int) $website->getId() === 0) {
            throw new BalanceException(__('Choose a website.'));
        }

        try {
            $customer = $this->customerRepository->get($email, $websiteId);
        } catch (NoSuchEntityException $exception) {
            throw new BalanceException(__('There is no customer with this email on this website.'));
        }

        $delta = (float) $amount;
        $this->balanceService->change(
            (int) $customer->getId(),
            $websiteId,
            $delta,
            BalanceService::UPDATED,
            $comment
        );
    }
}
