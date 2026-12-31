<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\ViewModel;

use CommerceMigration\CategoryPermissions\Model\ResourceModel\Permissions;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The rows for the admin screen.
 */
class Screen implements ArgumentInterface
{
    /** @var \CommerceMigration\CategoryPermissions\Model\ResourceModel\Permissions */
    private Permissions $permissions;

    /**
     * Constructor.
     *
     * @param Permissions $permissions
     */
    public function __construct(
        Permissions $permissions
    ) {
        $this->permissions = $permissions;
    }

    /**
     * Every stored permission.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRows(): array
    {
        return $this->permissions->all();
    }
}
