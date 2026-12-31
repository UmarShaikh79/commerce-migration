<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\ViewModel;

use CommerceMigration\PurchaseOrder\Data\Member;
use CommerceMigration\PurchaseOrder\Model\Status;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Members;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Rules;
use CommerceMigration\PurchaseOrder\Service\AccessService;
use CommerceMigration\PurchaseOrder\Service\DecisionService;
use CommerceMigration\PurchaseOrder\Service\RuleService;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the purchase order pages show.
 */
class Screen implements ArgumentInterface
{
    /** @var Session */
    private Session $session;

    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var AccessService */
    private AccessService $access;

    /** @var DecisionService */
    private DecisionService $decisions;

    /** @var RuleService */
    private RuleService $ruleService;

    /** @var Rules */
    private Rules $rules;

    /** @var Members */
    private Members $members;

    /** @var Orders */
    private Orders $orders;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $currency;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param RequestInterface $request
     * @param AccessService $access
     * @param DecisionService $decisions
     * @param RuleService $ruleService
     * @param Rules $rules
     * @param Members $members
     * @param Orders $orders
     * @param CustomerRepositoryInterface $customers
     * @param PriceCurrencyInterface $currency
     * @param Json $json
     */
    public function __construct(
        Session $session,
        RequestInterface $request,
        AccessService $access,
        DecisionService $decisions,
        RuleService $ruleService,
        Rules $rules,
        Members $members,
        Orders $orders,
        CustomerRepositoryInterface $customers,
        PriceCurrencyInterface $currency,
        Json $json
    ) {
        $this->session = $session;
        $this->request = $request;
        $this->access = $access;
        $this->decisions = $decisions;
        $this->ruleService = $ruleService;
        $this->rules = $rules;
        $this->members = $members;
        $this->orders = $orders;
        $this->customers = $customers;
        $this->currency = $currency;
        $this->json = $json;
    }

    /**
     * Get customer id.
     *
     * @return int
     */
    public function getCustomerId(): int
    {
        return (int) $this->session->getCustomerId();
    }

    /**
     * Get member.
     *
     * @return Member
     */
    public function getMember(): Member
    {
        return $this->members->of($this->getCustomerId());
    }

    /**
     * Get tab.
     *
     * @return string
     */
    public function getTab(): string
    {
        $tab = (string) $this->request->getParam('tab');
        $tabs = $this->getTabs();

        return isset($tabs[$tab]) ? $tab : 'mine';
    }

    /**
     * Get tabs.
     *
     * @return array<string, string>
     */
    public function getTabs(): array
    {
        $tabs = [
            'mine' => (string) __('My Purchase Orders'),
            'approval' => (string) __('Requires My Approval'),
            'company' => (string) __('Company Purchase Orders'),
        ];
        if ($this->ruleService->mayView($this->getCustomerId())) {
            $tabs['rules'] = (string) __('Approval Rules');
        }

        return $tabs;
    }

    /**
     * Get orders.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOrders(): array
    {
        $lists = $this->access->lists($this->getCustomerId());

        return $lists[$this->getTab()] ?? [];
    }

    /**
     * Get order.
     *
     * @return array<string, mixed>
     */
    public function getOrder(): array
    {
        return $this->access->visible((int) $this->request->getParam('id'), $this->getCustomerId());
    }

    /**
     * The buttons this customer has on an order.
     *
     * @param array<string,mixed> $order
     * @return array<string, string> Label by action.
     */
    public function getActions(array $order): array
    {
        $customerId = $this->getCustomerId();
        $actions = [];
        if ($this->access->canDecide($order, $customerId)) {
            $actions['approve'] = (string) __('Approve');
            $actions['reject'] = (string) __('Reject');
        }

        if ($this->decisions->canCancel($order, $customerId)) {
            $actions['cancel'] = (string) __('Cancel');
        }

        $own = (int) $order['creator_id'] === $customerId;
        if ($this->canPlace($order, $own)) {
            $actions['place'] = (string) __('Place Order');
        }

        if ($own) {
            $actions['addtocart'] = (string) __('Add Items to Cart');
        }

        return $actions;
    }

    /**
     * Get lines.
     *
     * @param array<string,mixed> $order
     * @return array<int, array<string, mixed>>
     */
    public function getLines(array $order): array
    {
        return (array) $this->json->unserialize($order['snapshot'] ?: '[]');
    }

    /**
     * Get comments.
     *
     * @param array<string,mixed> $order
     * @return array<int, array<string, mixed>>
     */
    public function getComments(array $order): array
    {
        return $this->orders->comments((int) $order['entity_id']);
    }

    /**
     * Get history.
     *
     * @param array<string,mixed> $order
     * @return array<int, array{date: string, text: string}>
     */
    public function getHistory(array $order): array
    {
        $texts = [
            'submit' => __('Submitted'),
            'apply_rules' => __('Approval rules applied'),
            'auto_approve' => __('Approved automatically'),
            'approve' => __('Approved'),
            'reject' => __('Rejected'),
            'cancel' => __('Canceled'),
            'place_order' => __('Order placed'),
            'place_order_fail' => __('The order could not be placed'),
        ];
        $history = [];
        foreach ($this->orders->logs((int) $order['entity_id']) as $row) {
            $text = (string) ($texts[$row['activity_type']] ?? $row['activity_type']);
            if ($row['owner_id']) {
                $text .= ' — ' . $this->getName((int) $row['owner_id']);
            }

            $history[] = ['date' => (string) $row['created_at'], 'text' => $text];
        }

        return $history;
    }

    /**
     * Get name.
     *
     * @param int $customerId
     * @return string
     */
    public function getName(int $customerId): string
    {
        try {
            $customer = $this->customers->getById($customerId);
        } catch (\Exception $exception) {
            return '';
        }

        return trim($customer->getFirstname() . ' ' . $customer->getLastname());
    }

    /**
     * Get status label.
     *
     * @param string $status
     * @return string
     */
    public function getStatusLabel(string $status): string
    {
        return (string) __(ucfirst(str_replace('_', ' ', $status)));
    }

    /**
     * Get rules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRules(): array
    {
        return $this->rules->ofCompany($this->getMember()->getCompanyId());
    }

    /**
     * May manage rules.
     *
     * @return bool
     */
    public function mayManageRules(): bool
    {
        return $this->ruleService->mayManage($this->getCustomerId());
    }

    /**
     * The values of the rule form.
     *
     * @return array<string, mixed>
     */
    public function getRuleForm(): array
    {
        $ruleId = (int) $this->request->getParam('id');
        $form = [
            'rule_id' => 0, 'name' => '', 'description' => '', 'is_active' => 1, 'attribute' => 'grand_total',
            'operator' => '>', 'value' => '', 'approvers' => [], 'applies_to' => [],
        ];
        $rule = $this->rules->find($ruleId, $this->getMember()->getCompanyId());
        if ($rule === []) {
            return $form;
        }

        $conditions = (array) $this->json->unserialize($rule['conditions_serialized'] ?: '[]');
        $condition = (array) ($conditions['conditions'][0] ?? []);
        foreach ($this->rules->approvers($ruleId) as $row) {
            if ((int) $row['requires_admin_approval']) {
                $form['approvers'][] = 'admin';
            }

            if ((int) $row['requires_manager_approval']) {
                $form['approvers'][] = 'manager';
            }

            if ($row['role_id']) {
                $form['approvers'][] = (string) $row['role_id'];
            }
        }

        return [
            'rule_id' => $ruleId,
            'name' => (string) $rule['name'],
            'description' => (string) $rule['description'],
            'is_active' => (int) $rule['is_active'],
            'attribute' => (string) ($condition['attribute'] ?? 'grand_total'),
            'operator' => (string) ($condition['operator'] ?? '>'),
            'value' => (string) ($condition['value'] ?? ''),
            'approvers' => $form['approvers'],
            'applies_to' => (int) $rule['applies_to_all'] ? [] : $this->rules->roles($ruleId),
        ];
    }

    /**
     * Get approver options.
     *
     * @return array<string, string>
     */
    public function getApproverOptions(): array
    {
        $options = ['admin' => (string) __('Company Administrator'), 'manager' => (string) __('Purchaser\'s Manager')];
        foreach ($this->getRoles() as $roleId => $name) {
            $options[(string) $roleId] = $name;
        }

        return $options;
    }

    /**
     * Get roles.
     *
     * @return array<int, string>
     */
    public function getRoles(): array
    {
        return $this->members->roles($this->getMember()->getCompanyId());
    }

    /**
     * Price the screen.
     *
     * @param mixed $amount
     * @return string
     */
    public function price($amount): string
    {
        return $this->currency->format((float) $amount, false);
    }

    /**
     * Its creator places an approved order that is not an order yet.
     *
     * @param array<string,mixed> $order
     * @param bool $own
     * @return bool
     */
    private function canPlace(array $order, bool $own): bool
    {
        if (!$own) {
            return false;
        }

        if (!in_array((string) $order['status'], Status::PLACEABLE, true)) {
            return false;
        }

        return !$order['order_id'];
    }
}
