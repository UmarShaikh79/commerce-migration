<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Controller\Quote;

use CommerceMigration\NegotiableQuote\Controller\AbstractAction;
use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Service\AccessService;
use CommerceMigration\NegotiableQuote\Service\AttachmentService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends one attached file to who may see the quote.
 */
class Download extends AbstractAction implements HttpGetActionInterface
{
    /** @var AccessService */
    private AccessService $access;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var AttachmentService */
    private AttachmentService $attachments;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     * @param AccessService $access
     * @param Quotes $quotes
     * @param AttachmentService $attachments
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger,
        AccessService $access,
        Quotes $quotes,
        AttachmentService $attachments
    ) {
        parent::__construct($customerSession, $request, $resultFactory, $messages, $logger);
        $this->access = $access;
        $this->quotes = $quotes;
        $this->attachments = $attachments;
    }

    /**
     * Act the download.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        $rows = $this->quotes->attachmentsById([(int) $this->request->getParam('file')]);
        if ($rows === []) {
            throw new QuoteException(__('The file is not there.'));
        }

        $this->access->visibleQuote((int) $rows[0]['parent_id'], $customerId);

        $name = (string) $rows[0]['file_name'];

        return $this->resultFactory->create(ResultFactory::TYPE_RAW)
            ->setHeader('Content-Type', 'application/octet-stream', true)
            ->setHeader('Content-Disposition', 'attachment; filename="' . str_replace('"', '', $name) . '"', true)
            ->setContents($this->attachments->content($rows[0]));
    }
}
