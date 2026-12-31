<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\CompanyCredit\Model\Payment\CompanyCredit;
use CommerceMigration\Returns\ViewModel\Pages;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * A return of an order paid on account cannot be settled in store credit.
 */
class ReturnResolutions
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var OrderRepositoryInterface */
    private OrderRepositoryInterface $orders;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param OrderRepositoryInterface $orders
     */
    public function __construct(RequestInterface $request, OrderRepositoryInterface $orders)
    {
        $this->request = $request;
        $this->orders = $orders;
    }

    /**
     * After the choices are read.
     *
     * @param Pages $subject
     * @param array $choices
     * @return array
     */
    public function afterGetChoices(Pages $subject, array $choices): array
    {
        $orderId = (int) $this->request->getParam('order_id');
        if ($orderId === 0) {
            return $choices;
        }

        try {
            $order = $this->orders->get($orderId);
        } catch (NoSuchEntityException $exception) {
            return $choices;
        }

        if ($order->getPayment()->getMethod() === CompanyCredit::CODE) {
            $choices['resolution'] = array_filter(
                $choices['resolution'],
                static fn ($label): bool => !in_array((string) $label, ['Store Credit', (string) __('Store Credit')])
            );
        }

        return $choices;
    }
}
