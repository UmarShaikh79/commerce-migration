<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Block\Adminhtml;

use CommerceMigration\GiftWrapping\Data\Wrapping;
use CommerceMigration\GiftWrapping\Model\ResourceModel\Wrappings;
use CommerceMigration\GiftWrapping\Service\Media;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

/**
 * What the design list and form show.
 */
class Designs extends Template
{
    /** @var Wrappings */
    private Wrappings $wrappings;

    /** @var Media */
    private Media $media;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Wrappings $wrappings
     * @param Media $media
     * @param array $data
     */
    public function __construct(Context $context, Wrappings $wrappings, Media $media, array $data = [])
    {
        parent::__construct($context, $data);
        $this->wrappings = $wrappings;
        $this->media = $media;
    }

    /**
     * Every design.
     *
     * @return Wrapping[]
     */
    public function getDesigns(): array
    {
        return $this->wrappings->all();
    }

    /**
     * The design of the form, or a new one.
     *
     * @return Wrapping
     */
    public function getCurrent(): Wrapping
    {
        return $this->wrappings->find((int) $this->getRequest()->getParam('wrapping_id')) ?? new Wrapping();
    }

    /**
     * Names by store view.
     *
     * @param int $wrappingId
     * @return array<int, string>
     */
    public function getNames(int $wrappingId): array
    {
        return $this->wrappings->names($wrappingId);
    }

    /**
     * Websites a design is on; all of them for a new one.
     *
     * @param int $wrappingId
     * @return int[]
     */
    public function getWebsiteIds(int $wrappingId): array
    {
        if ($wrappingId !== 0) {
            return $this->wrappings->websiteIds($wrappingId);
        }

        return array_map(static fn ($website) => (int) $website->getId(), $this->_storeManager->getWebsites());
    }

    /**
     * The websites.
     *
     * @return \Magento\Store\Api\Data\WebsiteInterface[]
     */
    public function getWebsites(): array
    {
        return $this->_storeManager->getWebsites();
    }

    /**
     * The store views.
     *
     * @return \Magento\Store\Api\Data\StoreInterface[]
     */
    public function getStoreViews(): array
    {
        return $this->_storeManager->getStores();
    }

    /**
     * Address of a design's picture.
     *
     * @param Wrapping $wrapping
     * @return string
     */
    public function getImageUrl(Wrapping $wrapping): string
    {
        return $this->media->url($wrapping->image);
    }
}
