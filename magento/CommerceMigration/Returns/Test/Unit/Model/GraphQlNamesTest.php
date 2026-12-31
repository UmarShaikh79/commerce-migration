<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Test\Unit\Model;

use CommerceMigration\Returns\Model\GraphQl\StatusName;
use CommerceMigration\Returns\Model\GraphQl\Uid;
use CommerceMigration\Returns\Model\Status;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use PHPUnit\Framework\TestCase;

/**
 * Names and ids that GraphQL clients rely on.
 */
class GraphQlNamesTest extends TestCase
{
    public function testEveryStoredStatusHasAGraphQlName(): void
    {
        $schema = (string) file_get_contents(__DIR__ . '/../../../etc/schema.graphqls');
        preg_match('/enum ReturnStatus \{(.*?)\}/s', $schema, $found);
        $names = preg_split('/\s+/', trim($found[1]));

        foreach (Status::ALL as $status) {
            self::assertContains((new StatusName())->ofReturn($status), $names, $status);
        }
    }

    public function testAnIdThatIsNotANumberIsRefused(): void
    {
        self::assertSame(12, (new Uid())->decode((new Uid())->encode(12)));
        $this->expectException(GraphQlInputException::class);

        (new Uid())->decode('not-an-id');
    }
}
