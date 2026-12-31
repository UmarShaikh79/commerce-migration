<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Controller\Adminhtml\Manage;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Service\AttachmentService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Sends one attached file to the admin.
 */
class Download extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_NegotiableQuote::view_quotes';

    /** @var Quotes */
    private Quotes $quotes;

    /** @var AttachmentService */
    private AttachmentService $attachments;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Quotes $quotes
     * @param AttachmentService $attachments
     */
    public function __construct(
        Context $context,
        Quotes $quotes,
        AttachmentService $attachments
    ) {
        parent::__construct($context);
        $this->quotes = $quotes;
        $this->attachments = $attachments;
    }

    /**
     * Handle the request.
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $rows = $this->quotes->attachmentsById([(int) $this->getRequest()->getParam('file')]);
        if ($rows === []) {
            throw new QuoteException(__('The file is not there.'));
        }

        $name = (string) $rows[0]['file_name'];

        return $this->resultFactory->create(ResultFactory::TYPE_RAW)
            ->setHeader('Content-Type', 'application/octet-stream', true)
            ->setHeader('Content-Disposition', 'attachment; filename="' . str_replace('"', '', $name) . '"', true)
            ->setContents($this->attachments->content($rows[0]));
    }
}
