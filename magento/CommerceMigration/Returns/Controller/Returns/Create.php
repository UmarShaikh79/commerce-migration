<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Returns;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;

/**
 * Keeps the Commerce address rma/returns/create working: bookmarks and emails already sent point at it.
 */
class Create implements HttpGetActionInterface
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
        $value = (string) $this->request->getParam('order_id');

        return $this->redirects->create()->setPath('returns/request/create', ['order_id' => $value]);
    }
}
