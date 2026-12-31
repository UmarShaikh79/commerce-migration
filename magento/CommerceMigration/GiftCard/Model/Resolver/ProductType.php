<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use Magento\Framework\GraphQl\Query\Resolver\TypeResolverInterface;

/**
 * Names the GraphQL type of a gift card product.
 */
class ProductType implements TypeResolverInterface
{
    /**
     * Resolve type.
     *
     * @param array $data
     * @return string
     */
    public function resolveType(array $data): string
    {
        return ($data['type_id'] ?? '') === 'giftcard' ? 'GiftCardProduct' : '';
    }
}
