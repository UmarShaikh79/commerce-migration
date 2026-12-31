<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Plugin;

use CommerceMigration\MultipleWishlist\Model\Config;
use Magento\Wishlist\Helper\Rss as RssHelper;
use Magento\Wishlist\Model\Rss\Wishlist;

/**
 * The shared list's feed names the list.
 */
class FeedTitle
{
    private Config $config;

    private RssHelper $helper;

    public function __construct(Config $config, RssHelper $helper)
    {
        $this->config = $config;
        $this->helper = $helper;
    }

    /**
     * @param Wishlist $subject
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    public function afterGetRssData(Wishlist $subject, array $result): array
    {
        if (!$this->config->isEnabled()) {
            return $result;
        }

        $name = (string) $this->helper->getWishlist()->getData('name');
        if ($name === '') {
            return $result;
        }

        $result['title'] = $result['title'] . ': ' . $name;

        return $result;
    }
}
