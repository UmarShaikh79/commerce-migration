<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Controller\Purchaseorder;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;

/**
 * Keeps the Commerce address purchaseorder/purchaseorder working: bookmarks and emails already sent point at it.
 */
class Index implements HttpGetActionInterface
{
    /** @var \Magento\Framework\Controller\Result\RedirectFactory */
    private RedirectFactory $redirects;

    /**
     * Constructor.
     *
     * @param RedirectFactory $redirects
     */
    public function __construct(RedirectFactory $redirects)
    {
        $this->redirects = $redirects;
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        return $this->redirects->create()->setPath('purchaseorders/index/index');
    }
}
