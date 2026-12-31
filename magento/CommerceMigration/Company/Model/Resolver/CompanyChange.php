<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Resolver;

use CommerceMigration\Company\Service\AccountService;
use CommerceMigration\Company\Service\RegistrationService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * createCompany and updateCompany.
 */
class CompanyChange implements ResolverInterface
{
    /** @var CompanyContext */
    private CompanyContext $company;

    /** @var CompanyData */
    private CompanyData $data;

    /** @var RegistrationService */
    private RegistrationService $registrations;

    /** @var AccountService */
    private AccountService $accounts;

    /**
     * Constructor.
     *
     * @param CompanyContext $company
     * @param CompanyData $data
     * @param RegistrationService $registrations
     * @param AccountService $accounts
     */
    public function __construct(
        CompanyContext $company,
        CompanyData $data,
        RegistrationService $registrations,
        AccountService $accounts
    ) {
        $this->company = $company;
        $this->data = $data;
        $this->registrations = $registrations;
        $this->accounts = $accounts;
    }

    /**
     * @inheritdoc
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $input = (array) $args['input'];
        $address = (array) ($input['legal_address'] ?? []);
        $values = array_diff_key($input, ['legal_address' => 1, 'company_admin' => 1]) + $address;
        if (isset($address['street'])) {
            $values['street'] = implode("\n", (array) $address['street']);
        }

        if (isset($address['region'])) {
            $values['region'] = $address['region']['region'] ?? '';
            $values['region_id'] = (string) ($address['region']['region_id'] ?? '');
        }

        try {
            if ($field->getName() === 'createCompany') {
                $companyId = $this->registrations->register($values + (array) $input['company_admin']);

                return ['company' => $this->data->company($companyId)];
            }

            $customerId = $this->company->customerId($context);
            $this->accounts->saveProfile($customerId, $values);

            return ['company' => $this->data->company($this->company->companyId($customerId))];
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()));
        }
    }
}
