<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

use CommerceMigration\PurchaseOrder\Model\ResourceModel\Members;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Notices about purchase orders, with the store's Commerce mail settings.
 */
class Mailer
{
    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var TransportBuilder */
    private TransportBuilder $transports;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /** @var Orders */
    private Orders $orders;

    /** @var Members */
    private Members $members;

    /**
     * Constructor.
     *
     * @param CustomerRepositoryInterface $customers
     * @param TransportBuilder $transports
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     * @param Orders $orders
     * @param Members $members
     */
    public function __construct(
        CustomerRepositoryInterface $customers,
        TransportBuilder $transports,
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger,
        Orders $orders,
        Members $members
    ) {
        $this->customers = $customers;
        $this->transports = $transports;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
        $this->orders = $orders;
        $this->members = $members;
    }

    /**
     * Tell the buyer.
     *
     * @param int $entityId
     * @param string $event Name of the Commerce mail setting without its prefix.
     * @return void
     */
    public function toBuyer(int $entityId, string $event): void
    {
        $order = $this->orders->find($entityId);
        if ($order !== []) {
            $this->send((int) $order['creator_id'], $order, $event);
        }
    }

    /**
     * Ask everyone who can approve.
     *
     * @param int $entityId
     * @return void
     */
    public function toApprovers(int $entityId): void
    {
        $order = $this->orders->find($entityId);
        if ($order === []) {
            return;
        }

        $creatorId = (int) $order['creator_id'];
        $companyId = (int) $order['company_id'];
        $groups = [];
        foreach ($this->orders->approvals($entityId) as $approval) {
            $groups[] = $this->approverIds($approval, $creatorId, $companyId);
        }

        $recipients = array_merge([], ...$groups);
        foreach (array_diff(array_unique(array_filter($recipients)), [$creatorId]) as $customerId) {
            $this->send((int) $customerId, $order, 'purchase_order_approval_request');
        }
    }

    /**
     * Send the mailer.
     *
     * @param int $customerId
     * @param array<string,mixed> $order
     * @param string $event
     * @return void
     */
    private function send(int $customerId, array $order, string $event): void
    {
        try {
            $customer = $this->customers->getById($customerId);
            $storeId = (int) $customer->getStoreId() ?: (int) $this->storeManager->getDefaultStoreView()->getId();
            if (!$this->setting('enabled', $storeId)) {
                return;
            }

            $transport = $this->transports->setTemplateIdentifier($this->setting($event, $storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'name' => trim($customer->getFirstname() . ' ' . $customer->getLastname()),
                    'reference' => (string) $order['increment_id'],
                    'status' => str_replace('_', ' ', (string) $order['status']),
                ])
                ->setFromByScope('general', $storeId)
                ->addTo($customer->getEmail())
                ->getTransport();
            $transport->sendMessage();
        } catch (\Exception $exception) {
            $this->logger->error('Purchase order notice not sent.', ['exception' => $exception]);
        }
    }

    /**
     * Setting the mailer.
     *
     * @param string $field
     * @param int $storeId
     * @return string
     */
    private function setting(string $field, int $storeId): string
    {
        $path = 'sales_email/purchase_order_notification/' . $field;

        return (string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * The customers one approval step waits for.
     *
     * @param array<string,mixed> $approval
     * @param int $creatorId
     * @param int $companyId
     * @return array
     */
    private function approverIds(array $approval, int $creatorId, int $companyId): array
    {
        if ($approval['approver_type'] === 'admin') {
            return [$this->members->administrator($companyId)];
        }

        if ($approval['approver_type'] === 'manager') {
            return [$this->members->of($creatorId)->getManagerId()];
        }

        return array_values($this->members->withRole($companyId, (int) $approval['role_id']));
    }
}
