<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Controller\Adminhtml\Report;

use CommerceMigration\MultipleWishlist\Block\Adminhtml\Report\Grid;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\View\LayoutInterface;

/**
 * Downloads the wish list report.
 */
class ExportExcel extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_MultipleWishlist::report';

    private FileFactory $files;

    private LayoutInterface $layout;

    public function __construct(Context $context, FileFactory $files, LayoutInterface $layout)
    {
        parent::__construct($context);
        $this->files = $files;
        $this->layout = $layout;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $grid = $this->layout->createBlock(Grid::class);

        return $this->files->create('wishlists.xml', $grid->getExcelFile(), DirectoryList::VAR_DIR);
    }
}
