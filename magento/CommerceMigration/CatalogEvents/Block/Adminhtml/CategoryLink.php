<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Block\Adminhtml;

use CommerceMigration\CatalogEvents\Model\ResourceModel\Events;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

/**
 * "Add Event" or "Edit Event" on the category form.
 */
class CategoryLink extends Template
{
    /** @var Events */
    private Events $events;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Events $events
     * @param array $data
     */
    public function __construct(Context $context, Events $events, array $data = [])
    {
        parent::__construct($context, $data);
        $this->events = $events;
    }

    /**
     * The link, when the category can have an event and the admin may manage them.
     *
     * @return string
     */
    protected function _toHtml()
    {
        $categoryId = (int) $this->getRequest()->getParam('id');
        if ($categoryId === 0) {
            return '';
        }

        if (!$this->_authorization->isAllowed('Magento_CatalogEvent::events')) {
            return '';
        }

        $event = $this->events->ofCategory($categoryId);
        $url = $this->getUrl('eventsadmin/manage/edit', $event === null
            ? ['category_id' => $categoryId]
            : ['event_id' => $event->id]);
        $label = $event === null ? __('Add Event') : __('Edit Event');

        return '<p><a href="' . $this->escapeUrl($url) . '">' . $this->escapeHtml($label) . '</a></p>';
    }
}
