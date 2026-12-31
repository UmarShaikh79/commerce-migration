<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Observer;

use CommerceMigration\AdminLog\Service\ChangeCollector;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Model\AbstractModel;

/**
 * Notes a record saved or deleted by a submitted admin form.
 */
class ModelSaved implements ObserverInterface
{
    private ChangeCollector $collector;

    private RequestInterface $request;

    public function __construct(ChangeCollector $collector, RequestInterface $request)
    {
        $this->collector = $collector;
        $this->request = $request;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        $model = $observer->getEvent()->getObject();
        if (!$model instanceof AbstractModel) {
            return;
        }

        if (!method_exists($this->request, 'isPost') || !$this->request->isPost()) {
            return;
        }

        $this->collector->add($model, $observer->getEvent()->getName() === 'model_delete_after');
    }
}
