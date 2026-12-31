<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Model;

use CommerceMigration\StoreCredit\Api\CartPaymentInterface;
use CommerceMigration\StoreCredit\Service\CartService;
use Magento\Quote\Api\CartRepositoryInterface;

/**
 * The API side of the cart box.
 */
class CartPayment implements CartPaymentInterface
{
    /** @var \CommerceMigration\StoreCredit\Service\CartService */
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
