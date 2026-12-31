<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * The signed in customer's company.
 */
class Company implements ResolverInterface
{
    /** @var CompanyContext */
    private CompanyContext $company;

    /** @var CompanyData */
    private CompanyData $data;

    /**
     * Constructor.
     *
     * @param CompanyContext $company
     * @param CompanyData $data
     */
    public function __construct(
        CompanyContext $company,
        CompanyData $data
    ) {
        $this->company = $company;
        $this->data = $data;
    }

    /**
     * @inheritdoc
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->company->customerId($context);

        return $this->data->company($this->company->companyId($customerId));
    }
}
