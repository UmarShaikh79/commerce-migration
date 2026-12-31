<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Service;

use CommerceMigration\AdminRoleLimits\Data\Scope;
use CommerceMigration\AdminRoleLimits\Service\ScopeService;
use Magento\Backend\Model\Auth\Session;

/**
 * The limit of the admin who is signed in.
 */
class CurrentScope
{
    /** @var Session */
    private Session $session;

    /** @var ScopeService */
    private ScopeService $scopes;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param ScopeService $scopes
     */
    public function __construct(
        Session $session,
        ScopeService $scopes
    ) {
        $this->session = $session;
        $this->scopes = $scopes;
    }

    /**
     * Not limited outside the admin, where there is nobody signed in.
     *
     * @return Scope
     */
    public function get(): Scope
    {
        $user = $this->session->getUser();

        return $user === null ? new Scope() : $this->scopes->forUser((int) $user->getId());
    }
}
