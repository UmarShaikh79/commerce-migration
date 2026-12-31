<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service\Target;

use CommerceMigration\ScheduledContent\Data\Field;
use Magento\Cms\Model\BlockFactory;
use Magento\Framework\Model\AbstractModel;

/**
 * Scheduled changes to CMS blocks.
 */
class BlockTarget extends ModelTarget
{
    /** @var BlockFactory */
    private BlockFactory $blocks;

    /**
     * Constructor.
     *
     * @param BlockFactory $blocks
     */
    public function __construct(BlockFactory $blocks)
    {
        $this->blocks = $blocks;
    }

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return (string) __('CMS Block');
    }

    /**
     * @inheritDoc
     */
    public function referenceHint(): string
    {
        return (string) __('Block ID or identifier');
    }

    /**
     * @inheritDoc
     */
    public function find(string $reference): int
    {
        if (ctype_digit($reference)) {
            return parent::find($reference);
        }

        return (int) $this->load((int) $this->blocks->create()->load($reference, 'identifier')->getId())->getId();
    }

    /**
     * @inheritDoc
     */
    public function fields(): array
    {
        return [
            'content' => new Field('content', (string) __('Content'), 'textarea'),
            'is_active' => $this->yesNo('is_active', (string) __('Enabled')),
            'title' => new Field('title', (string) __('Block Title'), 'text', [], true),
        ];
    }

    /**
     * @inheritDoc
     */
    protected function create(): AbstractModel
    {
        return $this->blocks->create();
    }
}
