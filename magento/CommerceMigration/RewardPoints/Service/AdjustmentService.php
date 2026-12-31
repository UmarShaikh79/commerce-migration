<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Exception\BalanceException;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * An administrator adds or removes points of a customer found by email.
 */
class AdjustmentService
{
    /** @var \Magento\Customer\Api\CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customerRepository;

    /** @var \CommerceMigration\RewardPoints\Service\PointsService */
    private PointsService $points;

    /**
     * Constructor.
     *
     * @param CustomerRepositoryInterface $customerRepository
     * @param PointsService $points
     */
    public function __construct(CustomerRepositoryInterface $customerRepository, PointsService $points)
    {
        $this->customerRepository = $customerRepository;
        $this->points = $points;
    }

    /**
     * Adjust.
     *
     * @param string $email
     * @param int $websiteId
     * @param string $points As typed: a negative number takes points away.
     * @param string $comment
     * @return void
     * @throws BalanceException
     */
    public function adjust(string $email, int $websiteId, string $points, string $comment): void
    {
        if (preg_match('/^-?[1-9][0-9]{0,6}$/', $points) !== 1) {
            throw new BalanceException(__('Enter a whole number of points other than zero.'));
        }

        if ($websiteId === 0) {
            throw new BalanceException(__('Choose a website.'));
        }

        try {
            $customer = $this->customerRepository->get($email, $websiteId);
        } catch (NoSuchEntityException $exception) {
            throw new BalanceException(__('There is no customer with this email on this website.'));
        }

        $change = new Change((int) $points, PointsService::ADMIN, $comment);
        $this->points->change((int) $customer->getId(), $websiteId, $change);
    }
}
