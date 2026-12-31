<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Model\Resolver;

use CommerceMigration\RequisitionList\Api\MyListsInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Adds a product to a requisition list.
 */
class AddSku implements ResolverInterface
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
        if (!$context->getUserId()) {
            throw new GraphQlAuthorizationException(__('Sign in first.'));
        }

        try {
            $this->mine->addSku(
                (int) $context->getUserId(),
                (int) $args['list_id'],
                (string) $args['sku'],
                (float) $args['quantity']
            );
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()), $exception);
        }

        return true;
    }
}
