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
 * Creates a requisition list.
 */
class Create implements ResolverInterface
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

        $input = (array) ($args['input'] ?? []);
        try {
            $name = (string) ($input['name'] ?? '');
            $text = (string) ($input['description'] ?? '');
            $id = $this->mine->create((int) $context->getUserId(), $name, $text);
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()), $exception);
        }

        return ['id' => $id, 'name' => $name, 'description' => $text, 'items_count' => 0];
    }
}
