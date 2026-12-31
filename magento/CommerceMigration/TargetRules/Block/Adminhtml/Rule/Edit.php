<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Block\Adminhtml\Rule;

use Magento\Backend\Block\Widget\Form\Container;

/**
 * The buttons around the rule form.
 */
class Edit extends Container
{
    /**
     * Set up the buttons.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_objectId = 'id';
        $this->_blockGroup = 'CommerceMigration_TargetRules';
        $this->_controller = 'adminhtml_rule';
        $this->_mode = 'edit';
        parent::_construct();
        $this->buttonList->remove('reset');
        $this->buttonList->remove('delete');
        $id = (int) $this->getRequest()->getParam('id');
        if (!$id) {
            return;
        }

        $question = json_encode((string) __('Delete this rule?'));
        $url = json_encode($this->getUrl('*/*/delete', ['id' => $id]));
        $this->buttonList->add('delete', [
            'label' => __('Delete'),
            'class' => 'delete',
            'onclick' => 'deleteConfirm(' . $question . ', ' . $url . ', {data: {}})',
        ]);
    }

    /**
     * Back to the list.
     *
     * @return string
     */
    public function getBackUrl()
    {
        return $this->getUrl('*/*/');
    }

    /**
     * Where the form goes.
     *
     * @return string
     */
    public function getFormActionUrl()
    {
        return $this->getUrl('*/*/save');
    }
}
