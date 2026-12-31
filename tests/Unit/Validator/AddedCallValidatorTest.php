<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Validator;

use CommerceMigration\Data\PatchContext;
use CommerceMigration\Data\Rule;
use CommerceMigration\Validator\AddedCallValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Calls a change may not bring in.
 */
final class AddedCallValidatorTest extends TestCase
{
    private const BEFORE = "\$c->where('row_id');";

    /**
     * @return array<string, array{string, bool}>
     */
    public static function changes(): array
    {
        return [
            'link field' => ['$c->where($this->getMigrationLinkField(X::class));', true],
            'delete' => ["\$c->delete('t'); \$c->where('a');", false],
            'new object' => ['$c->where(new Thing);', false],
            'static call' => ['$c->where(Thing::wipe());', false],
            'second where' => ["\$c->where('a')->where('b');", false],
        ];
    }

    #[DataProvider('changes')]
    public function testAddedCalls(string $after, bool $allowed): void
    {
        $context = new PatchContext();
        $context->setOriginalCode(self::BEFORE);
        $context->setNewCode($after);
        $validator = new AddedCallValidator();

        self::assertSame($allowed, $validator->validate(new Rule(), $context) === []);
    }
}
