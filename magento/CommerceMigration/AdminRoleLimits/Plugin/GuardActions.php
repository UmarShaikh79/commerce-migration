<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Plugin;

use CommerceMigration\AdminRoleLimits\Data\Scope;
use CommerceMigration\AdminRoleLimits\Service\AccessRule;
use CommerceMigration\AdminRoleLimits\Service\CatalogScope;
use CommerceMigration\AdminRoleLimits\Service\Guard;
use CommerceMigration\AdminRoleLimits\Service\ScopeService;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;

/**
 * Stops a limited admin before an admin page runs.
 */
class GuardActions
{
    /** @var \Magento\Backend\Model\Auth\Session */
    private Session $session;

    /** @var \CommerceMigration\AdminRoleLimits\Service\ScopeService */
    private ScopeService $scopes;

    /** @var \CommerceMigration\AdminRoleLimits\Service\Guard */
    private Guard $guard;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /** @var \Magento\Framework\Controller\ResultFactory */
    private ResultFactory $resultFactory;

    /** @var AccessRule */
    private AccessRule $rule;

    /** @var CatalogScope */
    private CatalogScope $catalog;

    /** @var \Magento\Framework\Message\ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param ScopeService $scopes
     * @param Guard $guard
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param AccessRule $rule
     * @param CatalogScope $catalog
     */
    public function __construct(
        Session $session,
        ScopeService $scopes,
        Guard $guard,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        AccessRule $rule,
        CatalogScope $catalog
    ) {
        $this->session = $session;
        $this->scopes = $scopes;
        $this->guard = $guard;
        $this->request = $request;
        $this->resultFactory = $resultFactory;
        $this->messages = $messages;
        $this->rule = $rule;
        $this->catalog = $catalog;
    }

    /**
     * Run the page only when the admin may.
     *
     * @param ActionInterface $subject
     * @param callable $proceed
     * @return mixed
     */
    public function aroundExecute(ActionInterface $subject, callable $proceed)
    {
        $user = $this->session->getUser();
        if ($user === null) {
            return $proceed();
        }

        $scope = $this->scopes->forUser((int) $user->getId());
        $action = (string) $this->request->getFullActionName();
        $own = $this->ownPage($scope, strtolower($action));
        if ($own !== null) {
            return $own;
        }

        if ($this->guard->allows($scope, $action, $this->request->getParams())) {
            return $proceed();
        }

        if ($this->request->isAjax()) {
            $json = $this->resultFactory->create(ResultFactory::TYPE_JSON);

            return $json->setData(['error' => true, 'message' => (string) __('Your role does not allow this.')]);
        }

        $this->messages->addErrorMessage((string) __('Your role does not allow this.'));
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('sales/order/index');
    }

    /**
     * A report or the category page opened without a website or category goes to one of the role.
     *
     * @param Scope $scope
     * @param string $action
     * @return \Magento\Framework\Controller\ResultInterface|null
     */
    private function ownPage(Scope $scope, string $action)
    {
        $params = $this->ownParams($scope, $action);
        if ($params === []) {
            return null;
        }

        if (reset($params) === 0) {
            return null;
        }

        $path = $action === 'catalog_category_index' ? 'catalog/category/edit' : '*/*/*';
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath($path, $params);
    }

    /**
     * The website or category to open instead; empty when the address already says one.
     *
     * @param Scope $scope
     * @param string $action
     * @return array<string, int>
     */
    private function ownParams(Scope $scope, string $action): array
    {
        if ($this->rule->isReport($action)) {
            return $this->reportParams($scope);
        }

        if (!in_array($action, ['catalog_category_index', 'catalog_category_edit'], true)) {
            return [];
        }

        if ($this->request->getParam('id')) {
            return [];
        }

        if ($this->request->getParam('parent')) {
            return [];
        }

        return ['id' => $this->catalog->roots($scope)[0] ?? 0];
    }

    /**
     * A website of the role, unless the report was asked for one.
     *
     * @param Scope $scope
     * @return array<string, int>
     */
    private function reportParams(Scope $scope): array
    {
        if (array_filter(array_intersect_key($this->request->getParams(), ['website' => 1, 'store' => 1]))) {
            return [];
        }

        return ['website' => $scope->getWebsiteIds()[0] ?? 0];
    }
}
