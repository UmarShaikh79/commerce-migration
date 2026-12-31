<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Test\Unit\Validator;

use CommerceMigration\CustomerAttributes\Exception\AttributeException;
use CommerceMigration\CustomerAttributes\Mapper\AttributeInputMapper;
use CommerceMigration\CustomerAttributes\Validator\AttributeValidator;
use PHPUnit\Framework\TestCase;

/**
 * A new attribute needs a safe code and a known input; an existing one keeps both.
 */
class AttributeValidatorTest extends TestCase
{
    private const VALID = [
        'entity' => 'customer', 'code' => 'loyalty_no', 'label' => 'Loyalty number', 'input' => 'text',
    ];

    public function testValidNewAttributeAndOptionLines(): void
    {
        $input = (new AttributeInputMapper())->map(self::VALID + ['options' => "One\r\n\r\n Two "]);
        (new AttributeValidator())->validate($input);

        self::assertSame(['One', 'Two'], $input->getOptions());
    }

    public function testBadCode(): void
    {
        $this->assertRejected(['code' => '1 bad']);
    }

    public function testUnknownInput(): void
    {
        $this->assertRejected(['input' => 'gallery']);
    }

    public function testFormOfAnotherEntity(): void
    {
        $this->assertRejected(['forms' => ['customer_address_edit']]);
    }

    public function testShortestLongerThanLongest(): void
    {
        $this->assertRejected(['min_text_length' => '5', 'max_text_length' => '2']);
    }

    public function testExtensionWithPunctuation(): void
    {
        $this->assertRejected(['input' => 'file', 'file_extensions' => 'pdf,ph.p']);
    }

    public function testRequiredAndShownNeedsAStorefrontPage(): void
    {
        $this->assertRejected(['required' => '1', 'visible' => '1', 'forms' => ['adminhtml_checkout']]);
    }

    private function assertRejected(array $change): void
    {
        $this->expectException(AttributeException::class);
        (new AttributeValidator())->validate((new AttributeInputMapper())->map($change + self::VALID));
    }
}
