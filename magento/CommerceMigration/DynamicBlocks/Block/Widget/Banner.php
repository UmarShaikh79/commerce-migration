<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Block\Widget;

use CommerceMigration\DynamicBlocks\Model\Config;
use Magento\Framework\View\Element\Template;
use Magento\Widget\Block\BlockInterface;

/**
 * The place of dynamic blocks in a page. It answers to the class name Commerce stored in content and widgets.
 * The blocks are loaded by the browser, so that a cached page stays right for every visitor.
 */
class Banner extends Template implements BlockInterface
{
    private const ROTATIONS = ['random', 'series', 'shuffle'];

    /** @var int */
    private static int $places = 0;

    /**
     * A name for this place that is unique in the page.
     *
     * @return string
     */
    public function getElementId(): string
    {
        self::$places++;

        return 'dynamic-blocks-' . $this->getPlaceKey() . '-' . self::$places;
    }

    /**
     * What the browser needs to load and rotate the blocks.
     *
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $rotate = (string) $this->getData('rotate');
        $product = (int) $this->getRequest()->getParam('id');
        $isProductPage = $this->getRequest()->getFullActionName() === 'catalog_product_view';

        return [
            'url' => $this->getUrl('dynamicblocks/ajax/load'),
            'rotate' => in_array($rotate, self::ROTATIONS, true) ? $rotate : '',
            'key' => $this->getPlaceKey() . '_' . $this->_storeManager->getStore()->getId(),
            'params' => [
                'mode' => (string) ($this->getData('display_mode') ?: Config::MODE_FIXED),
                'ids' => $this->join('banner_ids'),
                'types' => $this->join('types'),
                'product_id' => $isProductPage ? $product : 0,
            ],
        ];
    }

    /**
     * The same for places that show the same blocks, so that they share a series.
     *
     * @return string
     */
    private function getPlaceKey(): string
    {
        $key = (string) ($this->getData('unique_id') ?: $this->join('banner_ids'));

        return substr(preg_replace('/[^a-z0-9]/i', '', $key), 0, 64);
    }

    /**
     * A widget value as a comma separated text.
     *
     * @param string $name
     * @return string
     */
    private function join(string $name): string
    {
        $value = $this->getData($name);

        return is_array($value) ? implode(',', $value) : (string) $value;
    }
}
