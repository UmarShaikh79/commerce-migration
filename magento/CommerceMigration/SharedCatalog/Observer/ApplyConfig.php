<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Observer;

use CommerceMigration\SharedCatalog\Model\Config;
use CommerceMigration\SharedCatalog\Service\FeatureService;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Saving the B2B settings puts the switch into effect. Without company accounts it goes off.
 */
class ApplyConfig implements ObserverInterface
{
    /** @var FeatureService */
    private FeatureService $feature;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var WriterInterface */
    private WriterInterface $writer;

    /**
     * Constructor.
     *
     * @param FeatureService $feature
     * @param ScopeConfigInterface $scopeConfig
     * @param WriterInterface $writer
     */
    public function __construct(
        FeatureService $feature,
        ScopeConfigInterface $scopeConfig,
        WriterInterface $writer
    ) {
        $this->feature = $feature;
        $this->scopeConfig = $scopeConfig;
        $this->writer = $writer;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $website = (int) $observer->getEvent()->getData('website');
        $scope = $website ? ScopeInterface::SCOPE_WEBSITES : ScopeConfigInterface::SCOPE_TYPE_DEFAULT;
        $companies = $this->scopeConfig->isSetFlag('btob/website_configuration/company_active', $scope, $website);
        if (!$companies) {
            $this->writer->save(Config::ACTIVE, 0, $scope, $website);
        }
        $this->feature->apply();
    }
}
