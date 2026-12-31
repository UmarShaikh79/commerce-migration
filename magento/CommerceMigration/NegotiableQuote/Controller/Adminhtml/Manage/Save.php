<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Controller\Adminhtml\Manage;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Service\EditMapper;
use CommerceMigration\NegotiableQuote\Service\SellerService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Saves a draft offer, or sends it to the buyer.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_NegotiableQuote::save_as_draft';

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
        $request = $this->getRequest();
        $quoteId = (int) $request->getParam('id');
        $send = (bool) $request->getParam('send');
        try {
            if ($send) {
                $this->_authorization->isAllowed('Magento_NegotiableQuote::send')
                    || throw new QuoteException(__('You may not send quotes.'));
            }

            $this->seller->save(
                $quoteId,
                (int) $this->_auth->getUser()->getId(),
                $this->mapper->terms($request),
                $this->mapper->edit($request),
                $send
            );
            $message = $send ? __('The offer was sent.') : __('The draft was saved.');
            $this->messageManager->addSuccessMessage((string) $message);
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Quote not saved.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage((string) __('It could not be saved.'));
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('quoteadmin/manage/view', ['id' => $quoteId]);
    }
}
