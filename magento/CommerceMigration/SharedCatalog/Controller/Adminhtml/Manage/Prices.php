<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Controller\Adminhtml\Manage;

use CommerceMigration\SharedCatalog\Service\PriceService;
use Magento\Backend\App\Action\Context;
use Psr\Log\LoggerInterface;

/**
 * Imports the catalog's own prices.
 */
class Prices extends AbstractChange
{
    /** @var PriceService */
    private PriceService $prices;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param LoggerInterface $logger
     * @param PriceService $prices
     */
    public function __construct(
        Context $context,
        LoggerInterface $logger,
        PriceService $prices
    ) {
        parent::__construct($context, $logger);
        $this->prices = $prices;
    }

    /**
     * @inheritdoc
     */
    protected function change(int $catalogId): int
    {
        $this->prices->import($catalogId, (string) $this->getRequest()->getParam('prices'));

        return $catalogId;
    }
}
