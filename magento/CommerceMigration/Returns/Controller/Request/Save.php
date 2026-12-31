<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Request;

use CommerceMigration\Returns\Controller\Action;
use CommerceMigration\Returns\Controller\ActionContext;
use CommerceMigration\Returns\Service\RequestService;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Takes a return request.
 */
class Save extends Action implements HttpPostActionInterface
{
    /** @var RequestService */
    private RequestService $requests;

    /**
     * Constructor.
     *
     * @param ActionContext $context
     * @param RequestService $requests
     */
    public function __construct(
        ActionContext $context,
        RequestService $requests
    ) {
        parent::__construct($context);
        $this->requests = $requests;
    }

    /**
     * @inheritDoc
     */
    protected function run(): ResultInterface
    {
        $request = $this->context->request;
        $order = $this->context->access->order((int) $request->getParam('order_id'));
        if ($order === null) {
            return $this->redirect('returns/request/index');
        }

        $returnId = 0;
        $done = $this->attempt(function () use ($order, $request, &$returnId) {
            $returnId = $this->requests->create(
                $order,
                (array) $request->getParam('items', []),
                (string) $request->getParam('comment'),
                trim((string) $request->getParam('contact_email'))
            )->id;
        }, (string) __('You submitted your return.'));
        if ($done) {
            return $this->redirect('returns/request/view', ['id' => $returnId]);
        }

        return $this->redirect('returns/request/create', ['order_id' => (int) $order->getEntityId()]);
    }
}
