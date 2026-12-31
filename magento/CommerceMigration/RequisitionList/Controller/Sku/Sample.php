<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller\Sku;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;

/**
 * An example of the file the quick order page takes.
 */
class Sample implements HttpGetActionInterface
{
    /** @var RawFactory */
    private RawFactory $results;

    /**
     * Constructor.
     *
     * @param RawFactory $results
     */
    public function __construct(
        RawFactory $results
    ) {
        $this->results = $results;
    }

    /**
     * Handle the request.
     *
     * @return Raw
     */
    public function execute(): Raw
    {
        return $this->results->create()
            ->setHeader('Content-Type', 'text/csv', true)
            ->setHeader('Content-Disposition', 'attachment; filename="quick-order.csv"', true)
            ->setContents("sku,qty\nSKU-1,1\nSKU-2,3\n");
    }
}
