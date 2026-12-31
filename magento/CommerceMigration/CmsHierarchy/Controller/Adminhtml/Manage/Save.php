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
use CommerceMigration\CmsHierarchy\Service\TreeSaver;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;

/**
 * Saves the tree of a place, or drops it in favour of the parent's.
 */
class Save extends Action implements HttpPostActionInterface
{
    /** @var TreeSaver */
    private TreeSaver $saver;

    /** @var ScopeManager */
    private ScopeManager $manager;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param ScopeMapper $scopes
     * @param Config $config
     * @param TreeSaver $saver
     * @param ScopeManager $manager
     */
    public function __construct(
        Context $context,
        ScopeMapper $scopes,
        Config $config,
        TreeSaver $saver,
        ScopeManager $manager
    ) {
        parent::__construct($context, $scopes, $config);
        $this->saver = $saver;
        $this->manager = $manager;
    }

    /**
     * Saves.
     *
     * @param Scope $scope
     * @return \Magento\Framework\Phrase
     */
    protected function change(Scope $scope)
    {
        if ($this->getRequest()->getParam('use_parent')) {
            $this->manager->useParent($scope);

            return __('You have saved the hierarchy.');
        }

        $rows = json_decode((string) $this->getRequest()->getParam('nodes'), true);
        $removed = array_filter(explode(',', (string) $this->getRequest()->getParam('removed')));
        $this->saver->save($scope, is_array($rows) ? $rows : [], array_map('intval', $removed));

        return __('You have saved the hierarchy.');
    }
}
