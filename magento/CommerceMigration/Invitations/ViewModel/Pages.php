<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\ViewModel;

use CommerceMigration\Invitations\Model\ResourceModel\Invitations;
use Magento\Customer\Model\Session;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the account page shows.
 */
class Pages implements ArgumentInterface
{
    /** @var \CommerceMigration\Invitations\Model\ResourceModel\Invitations */
    private Invitations $invitations;

    /** @var \Magento\Customer\Model\Session */
    private Session $session;

    /**
     * Constructor.
     *
     * @param Invitations $invitations
     * @param Session $session
     */
    public function __construct(
        Invitations $invitations,
        Session $session
    ) {
        $this->invitations = $invitations;
        $this->session = $session;
    }

    /**
     * Get mine.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMine(): array
    {
        return $this->invitations->all((int) $this->session->getCustomerId());
    }
}
