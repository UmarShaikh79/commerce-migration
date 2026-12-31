<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Observer;

use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Stores the blocks chosen on a price rule form. Saves made by code leave the links alone.
 */
class SaveRuleBanners implements ObserverInterface
{
    private const ACTIONS = [
        'sales_rule_promo_quote_save' => 'salesrule',
        'catalog_rule_promo_catalog_save' => 'catalogrule',
    ];

    /** @var Banners */
    private Banners $banners;

    /** @var Http */
    private Http $request;

    /**
     * Constructor.
     *
     * @param Banners $banners
     * @param Http $request
     */
    public function __construct(Banners $banners, Http $request)
    {
        $this->banners = $banners;
        $this->request = $request;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $kind = self::ACTIONS[$this->request->getFullActionName()] ?? '';
        $rule = $observer->getEvent()->getData('rule');
        if ($kind === '') {
            return;
        }

        if (!$rule) {
            return;
        }

        if (!$rule->getId()) {
            return;
        }

        $ids = array_filter(array_map('intval', (array) $this->request->getParam('related_banners', [])));
        $this->banners->saveRuleBanners($kind, (int) $rule->getId(), array_values($ids));
    }
}
