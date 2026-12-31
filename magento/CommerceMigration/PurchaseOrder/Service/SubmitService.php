<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

use CommerceMigration\PurchaseOrder\Data\Cart;
use CommerceMigration\PurchaseOrder\Data\Member;
use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Mapper\CartMapper;
use CommerceMigration\PurchaseOrder\Model\Config;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Members;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Rules;
use CommerceMigration\PurchaseOrder\Model\Status;
use CommerceMigration\PurchaseOrder\Service\AccessService;
use CommerceMigration\PurchaseOrder\Service\ApproverService;
use CommerceMigration\PurchaseOrder\Service\Mailer;
use CommerceMigration\PurchaseOrder\Service\PlacementService;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

/**
 * Makes a purchase order when a company buyer places an order.
 */
class SubmitService
{
    /** @var Config */
    private Config $config;

    /** @var Members */
    private Members $members;

    /** @var Orders */
    private Orders $orders;

    /** @var Rules */
    private Rules $rules;

    /** @var CartMapper */
    private CartMapper $mapper;

    /** @var ConditionMatcher */
    private ConditionMatcher $matcher;

    /** @var ApproverService */
    private ApproverService $approvers;

    /** @var AccessService */
    private AccessService $access;

    /** @var PlacementService */
    private PlacementService $placement;

    /** @var PlacingState */
    private PlacingState $state;

    /** @var Mailer */
    private Mailer $mailer;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Members $members
     * @param Orders $orders
     * @param Rules $rules
     * @param CartMapper $mapper
     * @param ConditionMatcher $matcher
     * @param ApproverService $approvers
     * @param AccessService $access
     * @param PlacementService $placement
     * @param PlacingState $state
     * @param Mailer $mailer
     * @param CartRepositoryInterface $carts
     * @param Json $json
     */
    public function __construct(
        Config $config,
        Members $members,
        Orders $orders,
        Rules $rules,
        CartMapper $mapper,
        ConditionMatcher $matcher,
        ApproverService $approvers,
        AccessService $access,
        PlacementService $placement,
        PlacingState $state,
        Mailer $mailer,
        CartRepositoryInterface $carts,
        Json $json
    ) {
        $this->config = $config;
        $this->members = $members;
        $this->orders = $orders;
        $this->rules = $rules;
        $this->mapper = $mapper;
        $this->matcher = $matcher;
        $this->approvers = $approvers;
        $this->access = $access;
        $this->placement = $placement;
        $this->state = $state;
        $this->mailer = $mailer;
        $this->carts = $carts;
        $this->json = $json;
    }

    /**
     * Stops the order when it needs approval. An order that needs none is noted and goes on.
     *
     * @param Quote $quote
     * @return void
     * @throws PurchaseOrderException
     */
    public function check(Quote $quote): void
    {
        $customerId = (int) $quote->getCustomerId();
        if ($customerId === 0) {
            return;
        }

        if ($this->state->isPlacing((int) $quote->getId())) {
            return;
        }

        if (!$this->config->isEnabled((int) $quote->getStoreId())) {
            return;
        }

        $member = $this->members->of($customerId);
        if ($member->getCompanyId() === 0) {
            return;
        }

        if (!$this->orders->isCompanyEnabled($member->getCompanyId())) {
            return;
        }

        $cart = $this->mapper->map($quote);
        $order = $this->orders->ofQuote((int) $quote->getId());
        if ($order !== []) {
            if ($this->isUnchanged($order, $cart)) {
                if (in_array((string) $order['status'], Status::PLACEABLE, true)) {
                    return;
                }

                if ($order['status'] === Status::APPROVAL_REQUIRED) {
                    throw new PurchaseOrderException(
                        __('Purchase order %1 is still waiting for approval.', $order['increment_id'])
                    );
                }
            }
        }

        $required = $this->required($member, $cart);
        $entityId = $this->store($quote, $member, $cart, $required);
        $this->orders->log($entityId, 'submit', $customerId);
        if ($required === []) {
            $this->orders->log($entityId, 'auto_approve', 0);
            $this->mailer->toBuyer($entityId, 'purchase_order_auto_approved');

            return;
        }

        $this->hold($quote, $entityId);
    }

    /**
     * Hold the submit service.
     *
     * @param Quote $quote
     * @param int $entityId
     * @return void
     * @throws PurchaseOrderException
     */
    private function hold(Quote $quote, int $entityId): void
    {
        $order = $this->orders->find($entityId);
        $this->lock($quote);
        $this->orders->log($entityId, 'apply_rules', 0);
        $paid = $this->placement->isOffline((string) $order['payment_method']);
        $event = 'purchase_order_approval_required' . ($paid ? '' : '_payment_details');
        $this->mailer->toBuyer($entityId, $event);
        $this->mailer->toApprovers($entityId);

        throw new PurchaseOrderException(__(
            'This order needs approval. It was saved as purchase order %1. Nothing has been charged.',
            $order['increment_id']
        ));
    }

    /**
     * The cart is put away at the prices it has, so that what is approved is what is ordered.
     *
     * @param Quote $quote
     * @return void
     */
    private function lock(Quote $quote): void
    {
        foreach ($quote->getAllItems() as $item) {
            $item->setCustomPrice($item->getConvertedPrice());
            $item->setOriginalCustomPrice($item->getConvertedPrice());
            $item->getProduct()->setIsSuperMode(true);
        }

        $quote->setIsActive(false);
        $this->carts->save($quote);
    }

    /**
     * Tells whether it is unchanged.
     *
     * @param array<string,mixed> $order
     * @param Cart $cart
     * @return bool
     */
    private function isUnchanged(array $order, Cart $cart): bool
    {
        return abs((float) $order['grand_total'] - $cart->getGrandTotal()) < 0.01;
    }

    /**
     * Required the submit service.
     *
     * @param Member $member
     * @param Cart $cart
     * @return array<int, array<int, array<string, mixed>>> Approvals needed, by rule id.
     */
    private function required(Member $member, Cart $cart): array
    {
        $customerId = $member->getCustomerId();
        if ($this->access->may($customerId, 'Magento_PurchaseOrder::autoapprove_purchase_order')) {
            return [];
        }

        $required = [];
        foreach ($this->rules->applyingTo($member->getCompanyId(), $member->getRoleId()) as $rule) {
            $conditions = $this->json->unserialize($rule['conditions_serialized'] ?: '[]');
            if (!$this->matcher->matches((array) $conditions, $cart)) {
                continue;
            }

            $needed = $this->approvers->required($this->rules->approvers((int) $rule['rule_id']), $member);
            if ($needed !== []) {
                $required[(int) $rule['rule_id']] = $needed;
            }
        }

        return $required;
    }

    /**
     * Store the submit service.
     *
     * @param Quote $quote
     * @param Member $member
     * @param Cart $cart
     * @param array<int,array<int,array<string,mixed>>> $required
     * @return int
     */
    private function store(Quote $quote, Member $member, Cart $cart, array $required): int
    {
        $address = $quote->getShippingAddress();

        return $this->orders->store([
            'quote_id' => (int) $quote->getId(),
            'status' => $required === [] ? Status::APPROVED : Status::APPROVAL_REQUIRED,
            'creator_id' => $member->getCustomerId(),
            'company_id' => $member->getCompanyId(),
            'address_id' => (int) $address->getId(),
            'shipping_method' => (string) $address->getShippingMethod(),
            'payment_method' => (string) $quote->getPayment()->getMethod(),
            'grand_total' => $cart->getGrandTotal(),
            'snapshot' => $this->json->serialize($this->mapper->lines($quote)),
            'auto_approved' => (int) ($required === []),
        ], $required);
    }
}
