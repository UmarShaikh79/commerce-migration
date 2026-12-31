<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Plugin;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Service\QuoteEditLock;
use Magento\Quote\Model\Quote;

/**
 * A cart that is a quote takes no new lines and loses none, except through the quote itself.
 */
class LockOfferedCart
{
    /** @var Quotes */
    private Quotes $quotes;

    /** @var QuoteEditLock */
    private QuoteEditLock $lock;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     * @param QuoteEditLock $lock
     */
    public function __construct(
        Quotes $quotes,
        QuoteEditLock $lock
    ) {
        $this->quotes = $quotes;
        $this->lock = $lock;
    }

    /**
     * Runs before addProduct().
     *
     * @param Quote $subject
     * @param mixed $product
     * @param mixed $request
     * @param mixed $processMode
     * @return null
     * @throws QuoteException
     */
    public function beforeAddProduct(Quote $subject, $product, $request = null, $processMode = 'full')
    {
        $this->assertNotQuote($subject);

        return null;
    }

    /**
     * Runs before removeItem().
     *
     * @param Quote $subject
     * @param mixed $itemId
     * @return null
     * @throws QuoteException
     */
    public function beforeRemoveItem(Quote $subject, $itemId)
    {
        $this->assertNotQuote($subject);

        return null;
    }

    /**
     * A coupon would change a price that was agreed.
     *
     * @param Quote $subject
     * @param mixed $couponCode
     * @return null
     * @throws QuoteException
     */
    public function beforeSetCouponCode(Quote $subject, $couponCode)
    {
        if ((string) $couponCode === '') {
            return null;
        }

        if ((string) $couponCode === (string) $subject->getData('coupon_code')) {
            return null;
        }

        $this->assertNotQuote($subject);

        return null;
    }

    /**
     * Assert not quote.
     *
     * @param Quote $cart
     * @return void
     * @throws QuoteException
     */
    private function assertNotQuote(Quote $cart): void
    {
        if ($this->lock->isOpen()) {
            return;
        }

        if (!$cart->getId()) {
            return;
        }

        if ($this->quotes->find((int) $cart->getId()) === []) {
            return;
        }

        throw new QuoteException(__('This cart is a quote and cannot be changed. Set it aside on the My Quotes page.'));
    }
}
