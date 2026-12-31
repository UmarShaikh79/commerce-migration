<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Mapper;

use CommerceMigration\DynamicBlocks\Data\Selection;
use CommerceMigration\DynamicBlocks\Model\Config;

/**
 * Reads what a page asks for from the request.
 */
class SelectionMapper
{
    /**
     * Selection from request parameters.
     *
     * @param array<string,mixed> $params
     * @param int $storeId
     * @return Selection
     */
    public function map(array $params, int $storeId): Selection
    {
        $ids = array_filter(array_map('intval', $this->list($params['ids'] ?? '')));

        return new Selection(
            (string) ($params['mode'] ?? Config::MODE_FIXED),
            array_values(array_unique($ids)),
            array_values(array_filter($this->list($params['types'] ?? ''))),
            $storeId,
            (int) ($params['product_id'] ?? 0)
        );
    }

    /**
     * A comma separated value as a list.
     *
     * @param mixed $value
     * @return string[]
     */
    private function list($value): array
    {
        return is_string($value) ? array_map('trim', explode(',', $value)) : [];
    }
}
