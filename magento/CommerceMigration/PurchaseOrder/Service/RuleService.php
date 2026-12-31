<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

use CommerceMigration\PurchaseOrder\Data\RuleEdit;
use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Mapper\RuleMapper;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Members;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Rules;
use CommerceMigration\PurchaseOrder\Service\AccessService;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Approval rules, changed by people whose role allows it.
 */
class RuleService
{
    /** @var Rules */
    private Rules $rules;

    /** @var Members */
    private Members $members;

    /** @var AccessService */
    private AccessService $access;

    /** @var RuleMapper */
    private RuleMapper $mapper;

    /** @var Json */
    private Json $json;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Rules $rules
     * @param Members $members
     * @param AccessService $access
     * @param RuleMapper $mapper
     * @param Json $json
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Rules $rules,
        Members $members,
        AccessService $access,
        RuleMapper $mapper,
        Json $json,
        StoreManagerInterface $storeManager
    ) {
        $this->rules = $rules;
        $this->members = $members;
        $this->access = $access;
        $this->mapper = $mapper;
        $this->json = $json;
        $this->storeManager = $storeManager;
    }

    public const ATTRIBUTES = [
        'grand_total' => 'Order Total',
        'shipping_incl_tax' => 'Shipping Cost',
        'number_of_skus' => 'Number of SKUs',
    ];
    public const OPERATORS = [
        '>' => 'is more than',
        '<' => 'is less than',
        '>=' => 'is more than or equal to',
        '<=' => 'is less than or equal to',
    ];

    /**
     * May view.
     *
     * @param int $customerId
     * @return bool
     */
    public function mayView(int $customerId): bool
    {
        return $this->mayManage($customerId)
            || $this->access->may($customerId, 'Magento_PurchaseOrderRule::view_approval_rules');
    }

    /**
     * May manage.
     *
     * @param int $customerId
     * @return bool
     */
    public function mayManage(int $customerId): bool
    {
        $member = $this->members->of($customerId);
        if ($member->getCompanyId() === 0) {
            return false;
        }

        return $member->isAdmin()
            || $this->access->may($customerId, 'Magento_PurchaseOrderRule::manage_approval_rules');
    }

    /**
     * Add or change a rule of the customer's company.
     *
     * @param int $customerId
     * @param int $ruleId Zero for a new rule.
     * @param RuleEdit $edit
     * @return int
     * @throws PurchaseOrderException
     */
    public function save(int $customerId, int $ruleId, RuleEdit $edit): int
    {
        $companyId = $this->company($customerId);
        if ($ruleId !== 0) {
            if ($this->rules->find($ruleId, $companyId) === []) {
                throw new PurchaseOrderException(__('There is no such rule.'));
            }
        }

        $this->validate($companyId, $ruleId, $edit);
        $currency = (string) $this->storeManager->getStore()->getBaseCurrencyCode();
        $rule = [
            'name' => $edit->getName(),
            'description' => $edit->getDescription(),
            'is_active' => (int) $edit->isActive(),
            'applies_to_all' => (int) ($edit->getAppliesTo() === []),
            'company_id' => $companyId,
            'conditions_serialized' => $this->json->serialize($this->mapper->condition($edit, $currency)),
        ];
        if ($ruleId === 0) {
            $rule['created_by'] = $customerId;
        }

        $approvers = [];
        foreach ($edit->getApprovers() as $approver) {
            $approvers[] = $this->approverRow($approver);
        }

        return $this->rules->save($ruleId, $rule, $approvers, $edit->getAppliesTo());
    }

    /**
     * Delete the rule service.
     *
     * @param int $customerId
     * @param int $ruleId
     * @return void
     * @throws PurchaseOrderException
     */
    public function delete(int $customerId, int $ruleId): void
    {
        $this->rules->delete($ruleId, $this->company($customerId));
    }

    /**
     * Company the rule service.
     *
     * @param int $customerId
     * @return int
     * @throws PurchaseOrderException
     */
    private function company(int $customerId): int
    {
        if (!$this->mayManage($customerId)) {
            throw new PurchaseOrderException(__('You are not allowed to change approval rules.'));
        }

        return $this->members->of($customerId)->getCompanyId();
    }

    /**
     * Validate the rule service.
     *
     * @param int $companyId
     * @param int $ruleId
     * @param RuleEdit $edit
     * @return void
     * @throws PurchaseOrderException
     */
    private function validate(int $companyId, int $ruleId, RuleEdit $edit): void
    {
        if ($edit->getName() === '') {
            throw new PurchaseOrderException(__('Enter a name and a value.'));
        }

        if ($edit->getValue() < 0) {
            throw new PurchaseOrderException(__('Enter a name and a value.'));
        }

        if (!isset(self::ATTRIBUTES[$edit->getAttribute()], self::OPERATORS[$edit->getOperator()])) {
            throw new PurchaseOrderException(__('Choose what the rule looks at.'));
        }

        foreach ($this->rules->ofCompany($companyId) as $rule) {
            if ((int) $rule['rule_id'] === $ruleId) {
                continue;
            }

            if (strcasecmp((string) $rule['name'], $edit->getName()) !== 0) {
                continue;
            }

            throw new PurchaseOrderException(__('There is already a rule with this name.'));
        }

        $roles = array_keys($this->members->roles($companyId));
        $approvers = array_diff($edit->getApprovers(), ['admin', 'manager'], array_map('strval', $roles));
        if ($edit->getApprovers() === []) {
            throw new PurchaseOrderException(__('Choose who approves.'));
        }

        if ($approvers !== []) {
            throw new PurchaseOrderException(__('Choose who approves.'));
        }

        if (array_diff($edit->getAppliesTo(), $roles) !== []) {
            throw new PurchaseOrderException(__('Choose the roles the rule applies to.'));
        }
    }

    /**
     * Approver row.
     *
     * @param string $approver
     * @return array<string, mixed>
     */
    private function approverRow(string $approver): array
    {
        return [
            'role_id' => ctype_digit($approver) ? (int) $approver : null,
            'requires_admin_approval' => $approver === 'admin' ? 1 : null,
            'requires_manager_approval' => $approver === 'manager' ? 1 : null,
        ];
    }
}
