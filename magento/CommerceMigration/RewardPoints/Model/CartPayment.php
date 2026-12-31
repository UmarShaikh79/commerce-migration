<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model;

use CommerceMigration\RewardPoints\Api\CartPaymentInterface;
use CommerceMigration\RewardPoints\Service\CartService;
use Magento\Quote\Api\CartRepositoryInterface;

/**
 * The API side of the cart box.
 */
class CartPayment implements CartPaymentInterface
{
    /** @var \CommerceMigration\RewardPoints\Service\CartService */
    private CartService $cartService;

    /** @var \Magento\Quote\Api\CartRepositoryInterface */
    private CartRepositoryInterface $cartRepository;

    /**
     * Constructor.
     *
     * @param CartService $cartService
     * @param CartRepositoryInterface $cartRepository
     */
    public function __construct(
        CartService $cartService,
        CartRepositoryInterface $cartRepository
    ) {
        $this->cartService = $cartService;
        $this->cartRepository = $cartRepository;
    }

    /**
     * @inheritdoc
     */
    public function apply(int $cartId): bool
    {
        $this->cartService->toggle($this->cartRepository->getActive($cartId), true);

        return true;
    }

    /**
     * @inheritdoc
     */
    public function remove(int $cartId): bool
    {
        $this->cartService->toggle($this->cartRepository->getActive($cartId), false);

        return true;
    }
}
