<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Test\Unit\Service;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Mapper\NodeMapper;

/**
 * Small trees for the tests.
 */
class TreeFixture
{
    /**
     * One node.
     *
     * @param int $id
     * @param string $xpath
     * @param int $sortOrder
     * @param array<string,mixed> $more
     * @return Node
     */
    public static function node(int $id, string $xpath, int $sortOrder = 0, array $more = []): Node
    {
        $path = explode('/', $xpath);

        return (new NodeMapper())->map($more + [
            'node_id' => $id,
            'parent_node_id' => count($path) > 1 ? $path[count($path) - 2] : null,
            'level' => count($path),
            'sort_order' => $sortOrder,
            'request_url' => 'node-' . $id,
            'xpath' => $xpath,
            'scope' => 'default',
            'scope_id' => 0,
        ]);
    }
}
