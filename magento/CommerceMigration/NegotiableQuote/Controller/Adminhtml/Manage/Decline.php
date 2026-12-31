<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Controller\Adminhtml\Manage;

use CommerceMigration\NegotiableQuote\Service\EditMapper;
use CommerceMigration\NegotiableQuote\Service\SellerService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Declines a quote.
 */
class Decline extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_NegotiableQuote::decline';

    /** @var SellerService */
    private SellerService $seller;

    /** @var EditMapper */
    private EditMapper $mapper;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param SellerService $seller
     * @param EditMapper $mapper
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        SellerService $seller,
        EditMapper $mapper,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->seller = $seller;
        $this->mapper = $mapper;
        $this->logger = $logger;
    }

    /**
     * Handle the request.
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $quoteId = (int) $this->getRequest()->getParam('id');
        try {
            $this->seller->decline(
                $quoteId,
                (int) $this->_auth->getUser()->getId(),
                $this->mapper->edit($this->getRequest())
            );
            $this->messageManager->addSuccessMessage((string) __('The quote was declined.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Quote not declined.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage((string) __('It could not be saved.'));
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('quoteadmin/manage/view', ['id' => $quoteId]);
    }
}
