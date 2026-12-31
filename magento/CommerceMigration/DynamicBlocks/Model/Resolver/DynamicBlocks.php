<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Model\Resolver;

use CommerceMigration\CustomerSegments\Service\MembershipService;
use CommerceMigration\DynamicBlocks\Data\Selection;
use CommerceMigration\DynamicBlocks\Model\Config;
use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use CommerceMigration\DynamicBlocks\Service\BlockSelector;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * The dynamicBlocks query.
 */
class DynamicBlocks implements ResolverInterface
{
    private const KINDS = [
        'SPECIFIED' => '',
        'CART_PRICE_RULE_RELATED' => Config::MODE_CART_RULE,
        'CATALOG_PRICE_RULE_RELATED' => Config::MODE_CATALOG_RULE,
    ];

    private const LOCATIONS = [
        'CONTENT' => 'content',
        'HEADER' => 'header',
        'FOOTER' => 'footer',
        'LEFT' => 'leftcol',
        'RIGHT' => 'rightcol',
    ];

    /** @var Banners */
    private Banners $banners;

    /** @var BlockSelector */
    private BlockSelector $selector;

    /** @var MembershipService */
    private MembershipService $segments;

    /** @var Uid */
    private Uid $uid;

    /**
     * Constructor.
     *
     * @param Banners $banners
     * @param BlockSelector $selector
     * @param MembershipService $segments
     * @param Uid $uid
     */
    public function __construct(Banners $banners, BlockSelector $selector, MembershipService $segments, Uid $uid)
    {
        $this->banners = $banners;
        $this->selector = $selector;
        $this->segments = $segments;
        $this->uid = $uid;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $pageSize = (int) ($args['pageSize'] ?? 20);
        $page = (int) ($args['currentPage'] ?? 1);
        if ($pageSize < 1) {
            throw new GraphQlInputException(__('pageSize and currentPage must be greater than 0.'));
        }

        if ($page < 1) {
            throw new GraphQlInputException(__('pageSize and currentPage must be greater than 0.'));
        }

        $blocks = $this->find((array) ($args['input'] ?? []), $context);
        $items = [];
        foreach (array_slice($blocks, ($page - 1) * $pageSize, $pageSize) as $block) {
            $items[] = ['uid' => $this->uid->encode((string) $block->id), 'content' => ['html' => $block->content]];
        }

        return [
            'items' => $items,
            'page_info' => [
                'page_size' => $pageSize,
                'current_page' => $page,
                'total_pages' => (int) ceil(count($blocks) / $pageSize),
            ],
            'total_count' => count($blocks),
        ];
    }

    /**
     * Every block that matches the input.
     *
     * @param array<string,mixed> $input
     * @param \Magento\GraphQl\Model\Query\ContextInterface $context
     * @return \CommerceMigration\DynamicBlocks\Data\Block[]
     * @throws GraphQlInputException
     */
    private function find(array $input, $context): array
    {
        $type = (string) ($input['type'] ?? 'SPECIFIED');
        if (!isset(self::KINDS[$type])) {
            throw new GraphQlInputException(__('Incorrect value of input.type'));
        }

        $ids = $this->banners->idsOfKind(self::KINDS[$type]);
        if ($type === 'SPECIFIED') {
            if (!empty($input['dynamic_block_uids'])) {
                $asked = array_map(fn ($uid) => (int) $this->uid->decode($uid), $input['dynamic_block_uids']);
                $ids = array_values(array_intersect($ids, $asked));
            }
        }

        $types = array_values(array_intersect_key(self::LOCATIONS, array_flip($input['locations'] ?? [])));
        if ($types) {
            $typed = $this->banners->types($ids);
            $ids = array_values(array_filter($ids, static fn ($id) => array_intersect($types, $typed[$id] ?? [])));
        }

        $store = $context->getExtensionAttributes()->getStore();
        $selection = new Selection(self::KINDS[$type], $ids, [], (int) $store->getId(), 0);
        $segments = $this->segments->idsFor((int) $context->getUserId(), (int) $store->getWebsiteId());

        return $this->selector->blocks($ids, $selection, $segments);
    }
}
