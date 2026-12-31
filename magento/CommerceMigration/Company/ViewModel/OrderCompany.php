<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\ViewModel;

use CommerceMigration\Company\Model\ResourceModel\CompanyNames;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The company of the order on the admin order page.
 */
class OrderCompany implements ArgumentInterface
{
    /** @var CompanyNames */
    private CompanyNames $names;

    /** @var RequestInterface */
    private RequestInterface $request;

    /**
     * Constructor.
     *
     * @param CompanyNames $names
     * @param RequestInterface $request
     */
    public function __construct(
        CompanyNames $names,
        RequestInterface $request
    ) {
        $this->names = $names;
        $this->request = $request;
    }

    /**
     * Name the order company.
     *
     * @return string Empty when the order has no company.
     */
    public function name(): string
    {
        return (string) ($this->names->ofOrder((int) $this->request->getParam('order_id'))['company_name'] ?? '');
    }
}
