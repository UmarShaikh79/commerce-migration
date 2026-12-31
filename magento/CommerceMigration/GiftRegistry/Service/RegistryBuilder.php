<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Service;

use CommerceMigration\GiftRegistry\Data\Registrant;
use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Data\Type;
use CommerceMigration\GiftRegistry\Exception\RegistryException;
use CommerceMigration\GiftRegistry\Mapper\RegistryMapper;
use CommerceMigration\GiftRegistry\Model\Config;

/**
 * Fills a registry from the submitted form and says what is missing.
 */
class RegistryBuilder
{
    private const ADDRESS_REQUIRED = ['firstname', 'lastname', 'street', 'city', 'country_id', 'telephone'];

    private const ADDRESS_OPTIONAL = ['region', 'postcode', 'company'];

    /** @var Config */
    private Config $config;

    /** @var Regions */
    private Regions $regions;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Regions $regions
     */
    public function __construct(Config $config, Regions $regions)
    {
        $this->config = $config;
        $this->regions = $regions;
    }

    /**
     * Takes the form's values into the registry.
     *
     * @param Registry $registry
     * @param Type $type
     * @param array<string,mixed> $form
     * @return Registry
     * @throws RegistryException
     */
    public function fill(Registry $registry, Type $type, array $form): Registry
    {
        $registry->typeId = $type->id;
        $registry->title = $this->required($form, 'title', (string) __('Title'));
        $registry->message = $this->required($form, 'message', (string) __('Message'));
        $registry->public = !empty($form['is_public']);
        $registry->active = !empty($form['is_active']);
        $registry->event = [];
        $registry->custom = [];
        foreach ($type->attributes as $attribute) {
            if ($attribute->group === 'registrant') {
                continue;
            }

            $value = $this->value($form['registry'] ?? [], $attribute);
            if ($value === '') {
                continue;
            }

            if (in_array($attribute->code, RegistryMapper::EVENT_FIELDS, true)) {
                $registry->event[$attribute->code] = $value;
                continue;
            }

            $registry->custom[$attribute->code] = $value;
        }

        $registry->registrants = $this->registrants($type, (array) ($form['registrant'] ?? []));
        $registry->address = $this->address((array) ($form['address'] ?? []));

        return $registry;
    }

    /**
     * The named people; empty lines are left out.
     *
     * @param Type $type
     * @param array<int,mixed> $rows
     * @return Registrant[]
     * @throws RegistryException
     */
    private function registrants(Type $type, array $rows): array
    {
        $people = [];
        foreach ($rows as $row) {
            $person = new Registrant();
            $person->firstname = trim((string) ($row['firstname'] ?? ''));
            $person->lastname = trim((string) ($row['lastname'] ?? ''));
            $person->email = trim((string) ($row['email'] ?? ''));
            if ($person->firstname . $person->lastname . $person->email === '') {
                continue;
            }

            if ($person->firstname === '') {
                throw new RegistryException(__('Each registrant needs a first name, a last name and an email.'));
            }

            if ($person->lastname === '') {
                throw new RegistryException(__('Each registrant needs a first name, a last name and an email.'));
            }

            if (!filter_var($person->email, FILTER_VALIDATE_EMAIL)) {
                throw new RegistryException(__('Each registrant needs a first name, a last name and an email.'));
            }

            foreach ($type->attributes as $attribute) {
                $value = $attribute->group === 'registrant' ? $this->value($row, $attribute) : '';
                if ($value !== '') {
                    $person->custom[$attribute->code] = $value;
                }
            }

            $people[] = $person;
        }

        if ($people === []) {
            throw new RegistryException(__('Name at least one registrant.'));
        }

        if (count($people) > $this->config->maxRegistrants()) {
            throw new RegistryException(__('A registry names at most %1 people.', $this->config->maxRegistrants()));
        }

        return $people;
    }

    /**
     * Where the gifts go.
     *
     * @param array<string,mixed> $input
     * @return array<string, string>
     * @throws RegistryException
     */
    private function address(array $input): array
    {
        $address = [];
        foreach (array_merge(self::ADDRESS_REQUIRED, self::ADDRESS_OPTIONAL) as $field) {
            $value = trim((string) ($input[$field] ?? ''));
            if ($value === '') {
                if (in_array($field, self::ADDRESS_REQUIRED, true)) {
                    throw new RegistryException(__('Enter the whole shipping address.'));
                }
            }

            if ($value !== '') {
                $address[$field] = $value;
            }
        }

        return $this->regions->apply($address);
    }

    /**
     * A type field's value, checked against what the field takes.
     *
     * @param mixed $values
     * @param \CommerceMigration\GiftRegistry\Data\Attribute $attribute
     * @return string
     * @throws RegistryException
     */
    private function value($values, $attribute): string
    {
        $value = is_array($values) ? trim((string) ($values[$attribute->code] ?? '')) : '';
        if ($value === '') {
            if ($attribute->required) {
                throw new RegistryException(__('%1 is required.', $attribute->label));
            }

            return '';
        }

        $badOption = $attribute->type === 'select' && !isset($attribute->options[$value]);
        $badDate = $attribute->type === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);
        if ($badOption) {
            throw new RegistryException(__('%1 is not valid.', $attribute->label));
        }

        if ($badDate) {
            throw new RegistryException(__('%1 is not valid.', $attribute->label));
        }

        return $value;
    }

    /**
     * A field that must be filled.
     *
     * @param array<string,mixed> $form
     * @param string $field
     * @param string $label
     * @return string
     * @throws RegistryException
     */
    private function required(array $form, string $field, string $label): string
    {
        $value = trim((string) ($form[$field] ?? ''));
        if ($value === '') {
            throw new RegistryException(__('%1 is required.', $label));
        }

        return $value;
    }
}
