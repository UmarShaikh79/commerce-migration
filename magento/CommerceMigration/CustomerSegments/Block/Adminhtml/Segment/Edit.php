<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Block\Adminhtml\Segment;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\Registry;

/**
 * The buttons around the segment form.
 */
class Edit extends Container
{
    /** @var Registry */
    private Registry $registry;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param array $data
     */
    public function __construct(Context $context, Registry $registry, array $data = [])
    {
        $this->registry = $registry;
        parent::__construct($context, $data);
    }

    /**
     * Set up the buttons.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_objectId = 'id';
        $this->_blockGroup = 'CommerceMigration_CustomerSegments';
        $this->_controller = 'adminhtml_segment';
        $this->_mode = 'edit';
        parent::_construct();
        $this->buttonList->remove('reset');
        $this->buttonList->remove('delete');
        $id = (int) $this->getRequest()->getParam('id');
        if (!$id) {
            return;
        }

        $this->buttonList->add('delete', [
            'label' => __('Delete'),
            'class' => 'delete',
            'onclick' => $this->post(__('Delete this segment?'), $this->getUrl('*/*/delete', ['id' => $id])),
        ]);
        $this->buttonList->add('refresh', [
            'label' => __('Refresh Segment Data'),
            'onclick' => $this->post('', $this->getUrl('*/*/recalculate', ['id' => $id])),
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

    /**
     * Script of a button that posts.
     *
     * @param mixed $question
     * @param string $url
     * @return string
     */
    private function post($question, string $url): string
    {
        $data = json_encode(['action' => $url, 'data' => ['form_key' => $this->getFormKey()]]);
        if ($question) {
            return 'deleteConfirm(' . json_encode((string) $question) . ', ' . json_encode($url) . ', {data: {}})';
        }

        return "require(['mage/dataPost'], function () { jQuery.mage.dataPost().postData($data); })";
    }
}
