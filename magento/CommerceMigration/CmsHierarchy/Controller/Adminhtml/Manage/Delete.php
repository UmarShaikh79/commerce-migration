<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Controller\Adminhtml\Manage;

use CommerceMigration\CmsHierarchy\Data\Scope;
use CommerceMigration\CmsHierarchy\Mapper\ScopeMapper;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Service\ScopeManager;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Empties the trees of the chosen places.
 */
class Delete extends Action implements HttpPostActionInterface
{
    /** @var ScopeManager */
    private ScopeManager $manager;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param ScopeMapper $scopes
     * @param Config $config
     * @param ScopeManager $manager
     */
    public function __construct(Context $context, ScopeMapper $scopes, Config $config, ScopeManager $manager)
    {
        parent::__construct($context, $scopes, $config);
        $this->manager = $manager;
    }

    /**
     * Empties the trees of the chosen places.
     *
     * @param Scope $scope
     * @return \Magento\Framework\Phrase
     * @throws LocalizedException
     */
    protected function change(Scope $scope)
    {
        $targets = $this->scopes->mapAll($this->getRequest()->getParam('targets'));
        if ($targets === []) {
            throw new LocalizedException(__('Please correct the scope.'));
        }

        $this->manager->delete($targets);

        return __('You deleted the pages hierarchy from the selected scopes.');
    }
}
