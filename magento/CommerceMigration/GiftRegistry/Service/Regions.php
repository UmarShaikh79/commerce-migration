<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Service;

use CommerceMigration\GiftRegistry\Exception\RegistryException;
use Magento\Directory\Helper\Data as Directory;
use Magento\Directory\Model\RegionFactory;

/**
 * Turns the typed state or province into the shop's region, which shipping needs.
 */
class Regions
{
    /** @var RegionFactory */
    private RegionFactory $regions;

    /** @var Directory */
    private Directory $directory;

    /**
     * Constructor.
     *
     * @param RegionFactory $regions
     * @param Directory $directory
     */
    public function __construct(RegionFactory $regions, Directory $directory)
    {
        $this->regions = $regions;
        $this->directory = $directory;
    }

    /**
     * Adds the region's id where the country has such regions.
     *
     * @param array<string,string> $address
     * @return array<string, string>
     * @throws RegistryException
     */
    public function apply(array $address): array
    {
        $typed = $address['region'] ?? '';
        $country = $address['country_id'];
        $region = $this->regions->create()->loadByName($typed, $country);
        if (!$region->getId()) {
            $region = $this->regions->create()->loadByCode($typed, $country);
        }

        if ($region->getId()) {
            $address['region'] = (string) $region->getName();
            $address['region_id'] = (string) $region->getId();

            return $address;
        }

        if ($this->directory->isRegionRequired($country)) {
            throw new RegistryException(__('Enter a valid state or province.'));
        }

        return $address;
    }
}
