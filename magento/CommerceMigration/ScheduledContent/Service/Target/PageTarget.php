<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service\Target;

use CommerceMigration\ScheduledContent\Data\Field;
use Magento\Cms\Model\PageFactory;
use Magento\Framework\Model\AbstractModel;

/**
 * Scheduled changes to CMS pages.
 */
class PageTarget extends ModelTarget
{
    /** @var PageFactory */
    private PageFactory $pages;

    /**
     * Constructor.
     *
     * @param PageFactory $pages
     */
    public function __construct(PageFactory $pages)
    {
        $this->pages = $pages;
    }

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return (string) __('CMS Page');
    }

    /**
     * @inheritDoc
     */
    public function referenceHint(): string
    {
        return (string) __('Page ID or URL key');
    }

    /**
     * @inheritDoc
     */
    public function find(string $reference): int
    {
        if (ctype_digit($reference)) {
            return parent::find($reference);
        }

        return (int) $this->load((int) $this->pages->create()->load($reference, 'identifier')->getId())->getId();
    }

    /**
     * @inheritDoc
     */
    public function fields(): array
    {
        return [
            'content' => new Field('content', (string) __('Content'), 'textarea'),
            'content_heading' => new Field('content_heading', (string) __('Content Heading')),
            'is_active' => $this->yesNo('is_active', (string) __('Enabled')),
            'title' => new Field('title', (string) __('Page Title'), 'text', [], true),
            'page_layout' => new Field('page_layout', (string) __('Layout')),
            'meta_title' => new Field('meta_title', (string) __('Meta Title')),
            'meta_keywords' => new Field('meta_keywords', (string) __('Meta Keywords'), 'textarea'),
            'meta_description' => new Field('meta_description', (string) __('Meta Description'), 'textarea'),
        ];
    }

    /**
     * @inheritDoc
     */
    protected function create(): AbstractModel
    {
        return $this->pages->create();
    }
}
