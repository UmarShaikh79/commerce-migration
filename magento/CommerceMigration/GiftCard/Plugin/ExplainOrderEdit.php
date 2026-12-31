<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Plugin;

use Magento\Backend\Model\Session\Quote;
use Magento\Framework\Message\ManagerInterface;

/**
 * Editing an order cancels it, so what its cards paid goes to store credit.
 */
class ExplainOrderEdit
{
    /** @var Quote */
    private Quote $session;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param Quote $session
     * @param ManagerInterface $messages
     */
    public function __construct(Quote $session, ManagerInterface $messages)
    {
        $this->session = $session;
        $this->messages = $messages;
    }

    /**
     * Runs before execute().
     *
     * @return void
     */
    public function beforeExecute(): void
    {
        $order = $this->session->getOrder();
        if (!$order->getCustomerId()) {
            return;
        }

        if ((float) $order->getData('base_gift_cards_amount') <= 0) {
            return;
        }

        $this->messages->addNoticeMessage(
            __('The gift card amount of this order goes to the customer as store credit, where it is available.')
        );
    }
}
