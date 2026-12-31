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
 * One return.
 */
class View extends Action implements HttpGetActionInterface
{
    /**
     * @inheritDoc
     */
    protected function run(): ResultInterface
    {
        $rma = $this->context->access->rma((int) $this->context->request->getParam('id'));

        return $rma === null ? $this->redirect('returns/request/index') : $this->page((string) __('Return'));
    }
}
