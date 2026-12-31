<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\ViewModel;

use CommerceMigration\CustomerAttributes\Model\AttributeTypes;
use CommerceMigration\CustomerAttributes\Service\FieldProvider;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Current values for the registration, account and address forms.
 */
class Fields implements ArgumentInterface
{
    /** @var \CommerceMigration\CustomerAttributes\Service\FieldProvider */
    private FieldProvider $provider;

    /** @var \Magento\Customer\Model\Session */
    private Session $session;

    /** @var \Magento\Customer\Api\CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var \Magento\Customer\Api\AddressRepositoryInterface */
    private AddressRepositoryInterface $addresses;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /**
     * Constructor.
     *
     * @param FieldProvider $provider
     * @param Session $session
     * @param CustomerRepositoryInterface $customers
     * @param AddressRepositoryInterface $addresses
     * @param RequestInterface $request
     */
    public function __construct(
        FieldProvider $provider,
        Session $session,
        CustomerRepositoryInterface $customers,
        AddressRepositoryInterface $addresses,
        RequestInterface $request
    ) {
        $this->provider = $provider;
        $this->session = $session;
        $this->customers = $customers;
        $this->addresses = $addresses;
        $this->request = $request;
    }

    /**
     * Fields of a form.
     *
     * @param string $entity
     * @param string $formCode
     * @return \CommerceMigration\CustomerAttributes\Data\Field[]
     */
    public function getFields(string $entity, string $formCode): array
    {
        return $this->provider->get($entity, $formCode, $this->values($entity));
    }

    /**
     * What is stored now, or what was typed before an error.
     *
     * @param string $entity
     * @return array
     */
    private function values(string $entity): array
    {
        $typed = (array) $this->session->getCustomerFormData();
        if (!$this->session->isLoggedIn()) {
            return $typed;
        }

        $record = $this->record($entity);
        $values = [];
        foreach ($record === null ? [] : (array) $record->getCustomAttributes() as $attribute) {
            $values[$attribute->getAttributeCode()] = $attribute->getValue();
        }

        return $values;
    }

    /**
     * The customer, or the address being edited if it is theirs.
     *
     * @param string $entity
     * @return object|null
     */
    private function record(string $entity): ?object
    {
        $customerId = (int) $this->session->getCustomerId();
        if ($entity !== AttributeTypes::ADDRESS) {
            return $this->customers->getById($customerId);
        }

        $addressId = (int) $this->request->getParam('id');
        if ($addressId === 0) {
            return null;
        }

        $address = $this->addresses->getById($addressId);

        return (int) $address->getCustomerId() === $customerId ? $address : null;
    }
}
