<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Plugin;

use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Framework\View\Element\AbstractBlock;

/**
 * Removes prices from the page data when the visitor may not see them.
 */
class HidePriceData
{
    /** @var \CommerceMigration\CategoryPermissions\Service\AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param AccessService $access
     */
    public function __construct(
        AccessService $access
    ) {
        $this->access = $access;
    }

    /**
     * Price data used by the scripts of the product and listing pages.
     *
     * @param AbstractBlock $subject
     * @param string $result
     * @return string
     */
    public function afterGetJsonConfig(AbstractBlock $subject, $result)
    {
        if ($this->isAllowed($subject)) {
            return $result;
        }

        $config = json_decode((string) $result, true);

        return is_array($config) ? (string) json_encode($this->blank($config)) : $result;
    }

    /**
     * Price tags read by other sites.
     *
     * @param AbstractBlock $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml(AbstractBlock $subject, $result)
    {
        if ($subject->getNameInLayout() !== 'opengraph.general') {
            return $result;
        }

        if ($this->isAllowed($subject)) {
            return $result;
        }

        return (string) preg_replace('/<meta property="product:price:amount"[^>]*>/', '', (string) $result);
    }

    /**
     * Tells whether it is allowed.
     *
     * @param AbstractBlock $block
     * @return bool
     */
    private function isAllowed(AbstractBlock $block): bool
    {
        $product = $block->getProduct();

        return !$product || $this->access->canSeePrice((int) $product->getId());
    }

    /**
     * Blank the hide price data.
     *
     * @param mixed[] $config
     * @return mixed[]
     */
    private function blank(array $config): array
    {
        foreach ($config as $key => $value) {
            if ($key === 'amount') {
                $config[$key] = 0;
                continue;
            }

            if ($key === 'tierPrices') {
                $config[$key] = [];
                continue;
            }

            if (is_array($value)) {
                $config[$key] = $this->blank($value);
            }
        }

        return $config;
    }
}
