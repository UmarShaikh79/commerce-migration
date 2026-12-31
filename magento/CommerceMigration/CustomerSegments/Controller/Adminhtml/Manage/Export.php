<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Controller\Adminhtml\Manage;

use CommerceMigration\CustomerSegments\Service\ExportService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;

/**
 * Downloads the customers of a segment.
 */
class Export extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CustomerSegments::manage';

    /** @var ExportService */
    private ExportService $export;

    /** @var FileFactory */
    private FileFactory $fileFactory;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param ExportService $export
     * @param FileFactory $fileFactory
     */
    public function __construct(
        Context $context,
        ExportService $export,
        FileFactory $fileFactory
    ) {
        parent::__construct($context);
        $this->export = $export;
        $this->fileFactory = $fileFactory;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $id = (int) $this->getRequest()->getParam('id');

        return $this->fileFactory->create(
            'segment_' . $id . '_customers.csv',
            $this->export->csv($id),
            DirectoryList::VAR_DIR,
            'text/csv'
        );
    }
}
