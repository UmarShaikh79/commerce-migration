<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Test\Unit\Service;

use CommerceMigration\GiftRegistry\Data\Attribute;
use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Data\Type;
use CommerceMigration\GiftRegistry\Exception\RegistryException;
use CommerceMigration\GiftRegistry\Model\Config;
use CommerceMigration\GiftRegistry\Service\Regions;
use CommerceMigration\GiftRegistry\Service\RegistryBuilder;
use PHPUnit\Framework\TestCase;

class RegistryBuilderTest extends TestCase
{
    /**
     * Event fields and the other fields of a type go to their own places.
     *
     * @return void
     */
    public function testFills(): void
    {
        $registry = $this->builder()->fill(new Registry(), $this->type(), $this->form());

        self::assertSame(['event_date' => '2027-06-01'], $registry->event);
        self::assertSame(['number_of_guests' => '80'], $registry->custom);
        self::assertSame(['role' => 'bride'], $registry->registrants[0]->custom);
        self::assertTrue($registry->public);
    }

    /**
     * A required field may not be empty.
     *
     * @return void
     */
    public function testRequiredField(): void
    {
        $form = $this->form();
        unset($form['registry']['event_date']);

        $this->expectException(RegistryException::class);
        $this->builder()->fill(new Registry(), $this->type(), $form);
    }

    /**
     * No more registrants than the shop allows.
     *
     * @return void
     */
    public function testTooManyRegistrants(): void
    {
        $form = $this->form();
        $form['registrant'][] = $form['registrant'][0];
        $form['registrant'][] = $form['registrant'][0];

        $this->expectException(RegistryException::class);
        $this->builder()->fill(new Registry(), $this->type(), $form);
    }

    /**
     * A builder that allows two registrants.
     *
     * @return RegistryBuilder
     */
    private function builder(): RegistryBuilder
    {
        $config = $this->createMock(Config::class);
        $config->method('maxRegistrants')->willReturn(2);

        $regions = $this->createMock(Regions::class);
        $regions->method('apply')->willReturnArgument(0);

        return new RegistryBuilder($config, $regions);
    }

    /**
     * A wedding with a date, a number of guests and a role per person.
     *
     * @return Type
     */
    private function type(): Type
    {
        $type = new Type();
        $type->id = 3;
        foreach (['event_date' => 'date', 'number_of_guests' => 'text', 'role' => 'select'] as $code => $kind) {
            $attribute = new Attribute();
            $attribute->code = $code;
            $attribute->type = $kind;
            $attribute->group = $code === 'role' ? 'registrant' : 'registry';
            $attribute->required = true;
            $attribute->options = ['bride' => 'Bride'];
            $type->attributes[] = $attribute;
        }

        return $type;
    }

    /**
     * A filled form.
     *
     * @return array<string, mixed>
     */
    private function form(): array
    {
        return [
            'title' => 'Our wedding',
            'message' => 'Thank you',
            'is_public' => '1',
            'registry' => ['event_date' => '2027-06-01', 'number_of_guests' => '80'],
            'registrant' => [['firstname' => 'Jo', 'lastname' => 'Doe', 'email' => 'jo@example.com',
                'role' => 'bride']],
            'address' => ['firstname' => 'Jo', 'lastname' => 'Doe', 'street' => '1 Way', 'city' => 'Austin',
                'country_id' => 'US', 'telephone' => '555'],
        ];
    }
}
