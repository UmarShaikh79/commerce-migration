<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Resolver;

use CommerceMigration\Returns\Model\GraphQl\Presenter;
use CommerceMigration\Returns\Model\GraphQl\Shopper;
use CommerceMigration\Returns\Model\GraphQl\Uid;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * One return of the customer.
 */
class ReturnByUid implements ResolverInterface
{
    private Shopper $shopper;

    private Presenter $presenter;

    private Uid $uid;

    public function __construct(Shopper $shopper, Presenter $presenter, Uid $uid)
    {
        $this->shopper = $shopper;
        $this->presenter = $presenter;
        $this->uid = $uid;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $rma = $this->shopper->rma($context, $this->uid->decode((string) ($args['uid'] ?? '')));

        return $this->presenter->present($rma);
    }
}
