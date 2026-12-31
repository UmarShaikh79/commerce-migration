<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Plugin;

use CommerceMigration\AdminRoleLimits\Service\ScopeService;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\Authorization;

/**
 * A limited admin has no web API access: its answers cannot be filtered.
 */
class GuardApi
{
    /** @var \Magento\Authorization\Model\UserContextInterface */
    private UserContextInterface $userContext;

    /** @var \CommerceMigration\AdminRoleLimits\Service\ScopeService */
    private ScopeService $scopes;

    /**
     * Constructor.
     *
     * @param UserContextInterface $userContext
     * @param ScopeService $scopes
     */
    public function __construct(
        UserContextInterface $userContext,
        ScopeService $scopes
    ) {
        $this->userContext = $userContext;
        $this->scopes = $scopes;
    }

    /**
     * Refuse every permission for a limited admin.
     *
     * @param Authorization $subject
     * @param bool $allowed
     * @return bool
     */
    public function afterIsAllowed(Authorization $subject, $allowed)
    {
        if (!$allowed) {
            return false;
        }

        if ((int) $this->userContext->getUserType() !== UserContextInterface::USER_TYPE_ADMIN) {
            return true;
        }

        return !$this->scopes->forUser((int) $this->userContext->getUserId())->isLimited();
    }
}
