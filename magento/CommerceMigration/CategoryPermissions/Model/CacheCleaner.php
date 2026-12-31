<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Model;

use Magento\Framework\App\Cache\TypeListInterface;

/**
 * Pages built under the old rules are thrown away when the rules change.
 */
class CacheCleaner
{
    /** @var TypeListInterface */
    private TypeListInterface $types;

    /**
     * Constructor.
     *
     * @param TypeListInterface $types
     */
    public function __construct(
        TypeListInterface $types
    ) {
        $this->types = $types;
    }

    /**
     * Empties the page and block caches.
     *
     * @return void
     */
    public function clean(): void
    {
        $this->types->cleanType('block_html');
        $this->types->cleanType('full_page');
    }
}
