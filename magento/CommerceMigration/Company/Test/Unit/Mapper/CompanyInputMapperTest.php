<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Mapper;

use CommerceMigration\Company\Data\CompanyInput;
use CommerceMigration\Company\Data\CompanyInputFactory;
use CommerceMigration\Company\Mapper\CompanyInputMapper;
use PHPUnit\Framework\TestCase;

/**
 * The form cannot write columns it does not have.
 */
class CompanyInputMapperTest extends TestCase
{
    public function testOnlyKnownColumnsPassAndEmptyClears(): void
    {
        $factory = $this->getMockBuilder(CompanyInputFactory::class)->disableOriginalConstructor()
            ->onlyMethods(['create'])->getMock();
        $factory->method('create')->willReturn(new CompanyInput());
        $input = (new CompanyInputMapper($factory))->map([
            'entity_id' => '4',
            'company_name' => ' Name ',
            'legal_name' => '',
            'status' => '1',
            'super_user_id' => '99',
            'administrator_email' => 'a@example.com',
        ]);

        self::assertSame(4, $input->getCompanyId());
        self::assertSame(['company_name' => 'Name', 'legal_name' => null, 'status' => 1], $input->getFields());
        self::assertSame('a@example.com', $input->getAdministratorEmail());
    }
}
