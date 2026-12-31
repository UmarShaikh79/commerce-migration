<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Block\Adminhtml;

use CommerceMigration\ScheduledContent\Data\Update;
use CommerceMigration\ScheduledContent\Model\ResourceModel\Updates;
use CommerceMigration\ScheduledContent\Service\Clock;
use CommerceMigration\ScheduledContent\Service\Targets;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

/**
 * The "Scheduled Changes" section on a product, category, page, block or price rule form.
 */
class Upcoming extends Template
{
    /** Admin page => what it edits and the address part that holds the id. */
    private const FORMS = [
        'catalog_product_edit' => ['product', 'id'],
        'catalog_category_edit' => ['category', 'id'],
        'cms_page_edit' => ['cms_page', 'page_id'],
        'cms_block_edit' => ['cms_block', 'block_id'],
        'catalog_rule_promo_catalog_edit' => ['catalog_rule', 'id'],
        'sales_rule_promo_quote_edit' => ['cart_rule', 'id'],
    ];

    /** @var mixed */
    protected $_template = 'CommerceMigration_ScheduledContent::upcoming.phtml';

    /** @var Updates */
    private Updates $updates;

    /** @var Clock */
    private Clock $clock;

    /** @var Targets */
    private Targets $targets;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Updates $updates
     * @param Clock $clock
     * @param Targets $targets
     * @param array $data
     */
    public function __construct(
        Context $context,
        Updates $updates,
        Clock $clock,
        Targets $targets,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->updates = $updates;
        $this->clock = $clock;
        $this->targets = $targets;
    }

    /**
     * Open updates of what the form edits.
     *
     * @return Update[]
     */
    public function getUpdates(): array
    {
        $entityId = $this->getEntityId();

        return $entityId === 0 ? [] : $this->updates->openFor($this->form()[0], $entityId);
    }

    /**
     * The id in the form's address.
     *
     * @return int
     */
    public function getEntityId(): int
    {
        return (int) $this->getRequest()->getParam($this->form()[1]);
    }

    /**
     * The schedule screen, with what this form edits filled in.
     *
     * @return string
     */
    public function getNewUrl(): string
    {
        $type = $this->form()[0];
        $entityId = $this->getEntityId();
        $reference = $type === 'product' ? $this->targets->get($type)->name($entityId) : (string) $entityId;

        $query = ['type' => $type, 'reference' => $reference];

        return $this->getUrl('scheduleadmin/manage/index', ['_query' => $query]);
    }

    /**
     * A stored time in the admin's zone.
     *
     * @param string|null $utc
     * @return string
     */
    public function local(?string $utc): string
    {
        return $this->clock->toLocal($utc);
    }

    /**
     * What the current page edits.
     *
     * @return string[]
     */
    private function form(): array
    {
        return self::FORMS[(string) $this->getRequest()->getFullActionName()] ?? ['', ''];
    }

    /**
     * Only for admins who may schedule.
     *
     * @return string
     */
    protected function _toHtml()
    {
        if (!$this->_authorization->isAllowed('CommerceMigration_ScheduledContent::manage')) {
            return '';
        }

        return parent::_toHtml();
    }
}
