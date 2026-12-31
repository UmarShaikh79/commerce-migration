<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Controller\Cart;

use CommerceMigration\GiftWrapping\Data\Choice;
use CommerceMigration\GiftWrapping\Service\ChoiceSaver;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Saves the gift options chosen on the cart page.
 */
class Choose implements HttpPostActionInterface
{
    /** @var Session */
    private Session $session;

    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var ResultFactory */
    private ResultFactory $results;

    /** @var ChoiceSaver */
    private ChoiceSaver $saver;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param RequestInterface $request
     * @param ResultFactory $results
     * @param ChoiceSaver $saver
     * @param ManagerInterface $messages
     */
    public function __construct(
        Session $session,
        RequestInterface $request,
        ResultFactory $results,
        ChoiceSaver $saver,
        ManagerInterface $messages
    ) {
        $this->session = $session;
        $this->request = $request;
        $this->results = $results;
        $this->saver = $saver;
        $this->messages = $messages;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $choice = new Choice();
        $choice->orderWrappingId = (int) $this->request->getParam('wrapping_id');
        $choice->items = array_map('intval', (array) $this->request->getParam('item', []));
        $choice->giftReceipt = (bool) $this->request->getParam('gift_receipt');
        $choice->printedCard = (bool) $this->request->getParam('printed_card');
        try {
            $this->saver->save($this->session->getQuote(), $choice);
            $this->messages->addSuccessMessage((string) __('Your gift options were saved.'));
        } catch (LocalizedException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());
        }

        /** @var Redirect $redirect */
        $redirect = $this->results->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('checkout/cart');
    }
}
