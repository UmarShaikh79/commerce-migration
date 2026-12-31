<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Controller\Quote;

use CommerceMigration\NegotiableQuote\Controller\AbstractAction;
use CommerceMigration\NegotiableQuote\Service\AccessService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * One quote.
 */
class View extends AbstractAction implements HttpGetActionInterface
{
    /** @var AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     * @param AccessService $access
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger,
        AccessService $access
    ) {
        parent::__construct($customerSession, $request, $resultFactory, $messages, $logger);
        $this->access = $access;
    }

    /**
     * Act the view.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        // the Commerce address negotiable_quote/quote/view/quote_id/N lands here
        $commerceId = (int) $this->request->getParam('quote_id');
        if ($commerceId > 0) {
            return $this->redirect('quotes/quote/view', ['id' => $commerceId]);
        }

        $this->access->visibleQuote((int) $this->request->getParam('id'), $customerId);

        return $this->resultFactory->create(ResultFactory::TYPE_PAGE);
    }
}
