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
use CommerceMigration\NegotiableQuote\Service\EditMapper;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Turns the cart into a quote.
 */
class Request extends AbstractAction implements HttpPostActionInterface
{
    /** @var BuyerService */
    private BuyerService $buyer;

    /** @var CheckoutSession */
    private CheckoutSession $checkoutSession;

    /** @var EditMapper */
    private EditMapper $mapper;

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
     * @param EditMapper $mapper
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger,
        BuyerService $buyer,
        CheckoutSession $checkoutSession,
        EditMapper $mapper
    ) {
        parent::__construct($customerSession, $request, $resultFactory, $messages, $logger);
        $this->buyer = $buyer;
        $this->checkoutSession = $checkoutSession;
        $this->mapper = $mapper;
    }

    /**
     * Act the request.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        $quoteId = $this->buyer->request(
            $this->checkoutSession->getQuote(),
            (string) $this->request->getParam('name'),
            $this->mapper->edit($this->request)
        );
        $this->checkoutSession->clearQuote();
        $this->messages->addSuccessMessage((string) __('Your quote request was sent.'));

        return $this->redirect('quotes/quote/view', ['id' => $quoteId]);
    }
}
