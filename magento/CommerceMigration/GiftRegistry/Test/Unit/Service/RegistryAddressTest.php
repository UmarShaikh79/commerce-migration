<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Test\Unit\Service;

use CommerceMigration\GiftRegistry\Data\Item;
use CommerceMigration\GiftRegistry\Data\Registrant;
use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Items;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Registries;
use CommerceMigration\GiftRegistry\Service\RegistryAddress;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;

class RegistryAddressTest extends TestCase
{
    /**
     * Checkout learns where rates go to, but never the street or the full name.
     *
     * @return void
     */
    public function testStandInKeepsTheStreetSecret(): void
    {
        $item = new Item();
        $item->registryId = 2;
        $items = $this->createMock(Items::class);
        $items->method('find')->willReturn($item);

        $person = new Registrant();
        $person->firstname = 'Jo';
        $person->lastname = 'Doe';
        $registry = new Registry();
        $registry->id = 2;
        $registry->registrants = [$person];
        $registry->address = ['street' => '9 Secret Lane', 'city' => 'Austin', 'country_id' => 'US'];
        $registries = $this->createMock(Registries::class);
        $registries->method('find')->willReturn($registry);

        $quote = $this->createMock(Quote::class);
        $quote->method('getAllVisibleItems')->willReturn([new DataObject(['giftregistry_item_id' => 7])]);

        $standIns = (new RegistryAddress($items, $registries))->standIns($quote);

        self::assertSame(['Gift registry address #7'], $standIns[0]['street']);
        self::assertSame('D.', $standIns[0]['lastname']);
        self::assertSame('Austin', $standIns[0]['city']);
        self::assertStringNotContainsString('Secret', json_encode($standIns));
    }
}
