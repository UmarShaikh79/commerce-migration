<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Service;

use Magento\SalesRule\Model\ResourceModel\Coupon as CouponResource;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\CouponFactory;
use Magento\SalesRule\Model\RuleFactory;
use Psr\Log\LoggerInterface;

/**
 * Gives the customer a coupon of the rule's cart price rule, and the same one the next time.
 */
class CouponIssuer
{
    private RuleFactory $rules;

    private CouponFactory $coupons;

    private CouponResource $couponResource;

    private LoggerInterface $logger;

    public function __construct(
        RuleFactory $rules,
        CouponFactory $coupons,
        CouponResource $couponResource,
        LoggerInterface $logger
    ) {
        $this->rules = $rules;
        $this->coupons = $coupons;
        $this->couponResource = $couponResource;
        $this->logger = $logger;
    }

    /**
     * @param int $salesRuleId
     * @param int $couponId The one the customer already has; 0 for none.
     * @return array "id" and "code"; both empty when no coupon can be made.
     */
    public function execute(int $salesRuleId, int $couponId): array
    {
        $coupon = $this->coupons->create();
        if ($couponId > 0) {
            $this->couponResource->load($coupon, $couponId);
        }

        if ($coupon->getId()) {
            return ['id' => (int) $coupon->getId(), 'code' => (string) $coupon->getCode()];
        }

        try {
            $rule = $this->rules->create()->load($salesRuleId);
            // Magento gives a rule with generated codes its empty main coupon unless it is told to generate.
            if ($rule->getUseAutoGeneration()) {
                $rule->setCouponType(Rule::COUPON_TYPE_AUTO);
            }

            $coupon = $rule->getId() && $rule->getIsActive() ? $rule->acquireCoupon() : null;
        } catch (\Exception $exception) {
            $this->logger->error('Reminder coupon not made.', ['exception' => $exception]);
            $coupon = null;
        }

        if ($coupon === null || !$coupon->getId()) {
            return ['id' => null, 'code' => ''];
        }

        return ['id' => (int) $coupon->getId(), 'code' => (string) $coupon->getCode()];
    }
}
