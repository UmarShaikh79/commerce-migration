<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Model\Stage;

use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use Magento\PageBuilder\Model\Filter\Template;
use Magento\PageBuilder\Model\Stage\HtmlFilter;
use Magento\PageBuilder\Model\Stage\RendererInterface;

/**
 * The preview of a dynamic block on the Page Builder stage: its default content.
 */
class DynamicBlockRenderer implements RendererInterface
{
    /** @var Banners */
    private Banners $banners;

    /** @var Template */
    private Template $filter;

    /** @var HtmlFilter */
    private HtmlFilter $htmlFilter;

    /**
     * Constructor.
     *
     * @param Banners $banners
     * @param Template $filter
     * @param HtmlFilter $htmlFilter
     */
    public function __construct(Banners $banners, Template $filter, HtmlFilter $htmlFilter)
    {
        $this->banners = $banners;
        $this->filter = $filter;
        $this->htmlFilter = $htmlFilter;
    }

    /**
     * @inheritdoc
     */
    public function render(array $params): array
    {
        $result = ['title' => null, 'content' => null, 'error' => null];
        $bannerId = (int) ($params['block_id'] ?? 0);
        if ($bannerId === 0) {
            return $result;
        }

        $row = $this->banners->row($bannerId);
        if ($row === []) {
            $result['error'] = (string) __('Dynamic Block with ID: %1 doesn\'t exist', $bannerId);

            return $result;
        }

        $result['title'] = (string) $row['name'];
        if (!(int) $row['is_enabled']) {
            $result['error'] = (string) __('Dynamic Block disabled');

            return $result;
        }

        $content = (string) ($this->banners->contents($bannerId)[0] ?? '');
        $result['content'] = $this->htmlFilter->filterHtml($this->filter->filter($content));

        return $result;
    }
}
