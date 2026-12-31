<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Controller\Adminhtml\Manage;

use CommerceMigration\AdminLog\Service\LogExport;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Filesystem;

/**
 * Downloads the action log as CSV.
 */
class Export extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_AdminLog::manage';

    private LogExport $export;

    private Filesystem $filesystem;

    private FileFactory $files;

    public function __construct(Context $context, LogExport $export, Filesystem $filesystem, FileFactory $files)
    {
        parent::__construct($context);
        $this->export = $export;
        $this->filesystem = $filesystem;
        $this->files = $files;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $format = $this->getRequest()->getParam('format') === 'xml' ? 'xml' : 'csv';
        $path = 'export/admin_action_log.' . $format;
        $directory = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        $directory->create('export');
        $file = $directory->openFile($path, 'w');
        $user = trim((string) $this->getRequest()->getParam('user'));
        if ($format === 'xml') {
            $this->export->executeXml($file, $user);
        } else {
            $this->export->execute($file, $user);
        }

        $file->close();

        return $this->files->create(
            'admin_action_log.' . $format,
            ['type' => 'filename', 'value' => $path, 'rm' => true],
            DirectoryList::VAR_DIR
        );
    }
}
