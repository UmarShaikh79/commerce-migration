<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Service;

use CommerceMigration\Returns\Model\Config;
use Magento\Directory\Model\CountryFactory;
use Magento\Directory\Model\RegionFactory;

/**
 * Where the goods are to be sent: the returns address of the settings, or the shop's origin.
 */
class ReturnAddress
{
    /** @var Config */
    private Config $config;

    /** @var RegionFactory */
    private RegionFactory $regions;

    /** @var CountryFactory */
    private CountryFactory $countries;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param RegionFactory $regions
     * @param CountryFactory $countries
     */
    public function __construct(Config $config, RegionFactory $regions, CountryFactory $countries)
    {
        $this->config = $config;
        $this->regions = $regions;
        $this->countries = $countries;
    }

    /**
     * The address, line by line.
     *
     * @param int $storeId
     * @return string[]
     */
    public function lines(int $storeId): array
    {
        $own = !$this->config->value('sales/magento_rma/use_store_address', $storeId);
        $path = $own ? 'sales/magento_rma/' : 'shipping/origin/';
        $name = $this->config->value($own ? $path . 'store_name' : 'general/store_information/name', $storeId);
        $street = $own
            ? $this->config->value($path . 'address', $storeId)
            : trim($this->config->value($path . 'street_line1', $storeId) . ' '
                . $this->config->value($path . 'street_line2', $storeId));
        $region = $this->config->value($path . 'region_id', $storeId);
        if (is_numeric($region)) {
            $region = (string) $this->regions->create()->load($region)->getName();
        }

        $postcode = $this->config->value($path . ($own ? 'zip' : 'postcode'), $storeId);
        $town = trim($this->config->value($path . 'city', $storeId) . ', ' . $region . ' ' . $postcode, ', ');
        $countryId = $this->config->value($path . 'country_id', $storeId);
        $country = $countryId === '' ? '' : (string) $this->countries->create()->loadByCode($countryId)->getName();

        return array_values(array_filter([$name, $street, $town, $country]));
    }

    /**
     * @param int $storeId
     * @return array The return address in parts, as GraphQL asks for it.
     */
    public function parts(int $storeId): array
    {
        $own = !$this->config->value('sales/magento_rma/use_store_address', $storeId);
        $path = $own ? 'sales/magento_rma/' : 'shipping/origin/';
        $value = fn (string $key): string => $this->config->value($path . $key, $storeId);
        $regionId = $value('region_id');
        $region = is_numeric($regionId) ? $this->regions->create()->load($regionId) : null;
        $countryId = $value('country_id');
        $country = $countryId === '' ? null : $this->countries->create()->loadByCode($countryId);

        return [
            'contact_name' => $this->config->value(
                $own ? $path . 'store_name' : 'general/store_information/name',
                $storeId
            ),
            'street' => array_values(array_filter(
                $own ? [$value('address')] : [$value('street_line1'), $value('street_line2')]
            )),
            'city' => $value('city'),
            'region' => [
                'id' => $region ? (int) $region->getId() : null,
                'code' => $region ? (string) $region->getCode() : '',
                'name' => $region ? (string) $region->getName() : $regionId,
            ],
            'postcode' => $value($own ? 'zip' : 'postcode'),
            'country' => [
                'id' => $countryId,
                'two_letter_abbreviation' => $countryId,
                'full_name_english' => $country ? (string) $country->getName('en_US') : '',
            ],
        ];
    }
}
