<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Block\Adminhtml;

use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

/**
 * The list of companies with credit.
 */
class Credits extends Template
{
    /** @var \CommerceMigration\CompanyCredit\Model\ResourceModel\Credit */
    private CreditResource $resource;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CreditResource $resource
     * @param array $data
     */
    public function __construct(Context $context, CreditResource $resource, array $data = [])
    {
        parent::__construct($context, $data);
        $this->resource = $resource;
    }

    /**
     * Get the companies, searched by name.
     *
     * @return array
     */
    public function getCompanies(): array
    {
        return $this->resource->overview(trim((string) $this->getRequest()->getParam('q')));
    }
}
