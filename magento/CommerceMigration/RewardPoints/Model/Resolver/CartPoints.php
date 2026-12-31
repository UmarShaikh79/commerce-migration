<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Reward points used on a cart.
 */
class CartPoints implements ResolverInterface
{
    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        $quote = $value['model'];
        if (!$quote->getData('use_reward_points')) {
            return null;
        }

        return [
            'points' => (int) $quote->getData('reward_points_balance'),
            'money' => [
                'value' => (float) $quote->getData('reward_currency_amount'),
                'currency' => $quote->getQuoteCurrencyCode(),
            ],
        ];
    }
}
