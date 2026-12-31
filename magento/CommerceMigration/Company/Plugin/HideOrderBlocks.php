<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Service\OrderVisibility;
use Magento\Customer\Model\Session;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Sales\Block\Reorder\Sidebar;

/**
 * Recent orders need the right to view orders; company users have no reorder sidebar.
 */
class HideOrderBlocks
{
    /** @var OrderVisibility */
    private OrderVisibility $visibility;

    /** @var Session */
    private Session $session;

    /**
     * Constructor.
     *
     * @param OrderVisibility $visibility
     * @param Session $session
     */
    public function __construct(
        OrderVisibility $visibility,
        Session $session
    ) {
        $this->visibility = $visibility;
        $this->session = $session;
    }

    /**
     * Runs after toHtml().
     *
     * @param AbstractBlock $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml(AbstractBlock $subject, $result)
    {
        $customerId = (int) $this->session->getCustomerId();
        if ($subject instanceof Sidebar) {
            return $this->visibility->isCompanyUser($customerId) ? '' : $result;
        }

        return $this->visibility->canViewOwn($customerId) ? $result : '';
    }
}
