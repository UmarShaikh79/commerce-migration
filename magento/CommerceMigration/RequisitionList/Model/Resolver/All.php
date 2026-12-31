<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Model\Resolver;

use CommerceMigration\RequisitionList\Api\MyListsInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * The requisition lists of the customer.
 */
class All implements ResolverInterface
{
    /** @var \CommerceMigration\RequisitionList\Api\MyListsInterface */
    private MyListsInterface $mine;

    /**
     * Constructor.
     *
     * @param MyListsInterface $mine
     */
    public function __construct(
        MyListsInterface $mine
    ) {
        $this->mine = $mine;
    }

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
        return $context->getUserId() ? $this->mine->getLists((int) $context->getUserId()) : null;
    }
}
