<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * The tracking numbers of a return, or one of them.
 */
class Tracking implements ResolverInterface
{
    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $tracks = $value['tracks'] ?? [];
        $uid = (string) ($args['uid'] ?? '');

        return $uid === '' ? $tracks : array_values(array_filter($tracks, static fn (array $t) => $t['uid'] === $uid));
    }
}
