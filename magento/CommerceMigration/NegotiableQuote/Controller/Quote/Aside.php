<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Controller\Quote;

use CommerceMigration\NegotiableQuote\Controller\AbstractAction;
use CommerceMigration\NegotiableQuote\Service\BuyerService;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Puts an accepted quote aside.
 */
class Aside extends AbstractAction implements HttpPostActionInterface
{
    /** @var \CommerceMigration\NegotiableQuote\Service\BuyerService */
    private BuyerService $buyer;

    /** @var \Magento\Checkout\Model\Session */
    private CheckoutSession $checkoutSession;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     * @param BuyerService $buyer
     * @param CheckoutSession $checkoutSession
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger,
        BuyerService $buyer,
        CheckoutSession $checkoutSession
    ) {
        parent::__construct($customerSession, $request, $resultFactory, $messages, $logger);
        $this->buyer = $buyer;
        $this->checkoutSession = $checkoutSession;
    }

    /**
     * @inheritdoc
     */
    protected function act(int $customerId): ResultInterface
    {
        $quoteId = (int) $this->request->getParam('id');
        $this->buyer->setAside($quoteId, $customerId);
        $this->checkoutSession->clearQuote();

        return $this->redirect('quotes/quote/view', ['id' => $quoteId]);
    }
}
