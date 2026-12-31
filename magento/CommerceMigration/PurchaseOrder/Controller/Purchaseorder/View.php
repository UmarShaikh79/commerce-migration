<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Controller\Purchaseorder;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;

/**
 * Keeps the Commerce address purchaseorder/purchaseorder/view working: bookmarks and emails already sent point at it.
 */
class View implements HttpGetActionInterface
{
    /** @var \Magento\Framework\Controller\Result\RedirectFactory */
    private RedirectFactory $redirects;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /**
     * Constructor.
     *
     * @param RedirectFactory $redirects
     * @param RequestInterface $request
     */
    public function __construct(RedirectFactory $redirects, RequestInterface $request)
    {
        $this->redirects = $redirects;
        $this->request = $request;
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        $value = (string) $this->request->getParam('request_id');

        return $this->redirects->create()->setPath('purchaseorders/order/view', ['id' => $value]);
    }
}
