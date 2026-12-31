<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Request;

use CommerceMigration\Returns\Controller\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * The request form of an order.
 */
class Create extends Action implements HttpGetActionInterface
{
    /**
     * @inheritDoc
     */
    protected function run(): ResultInterface
    {
        $order = $this->context->access->order((int) $this->context->request->getParam('order_id'));

        if ($order === null) {
            return $this->redirect('returns/request/index');
        }

        return $this->page((string) __('Request a Return'));
    }
}
