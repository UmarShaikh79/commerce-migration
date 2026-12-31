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
use CommerceMigration\Validator\ForbiddenCodeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ForbiddenCodeValidatorTest extends TestCase
{
    #[DataProvider('riskyCode')]
    public function testRejectsNewRiskyConstruct(string $newCode): void
    {
        $this->assertNotSame([], $this->validate('$id = 1;', $newCode));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function riskyCode(): array
    {
        return [
            'shell' => ['shell_exec($cmd);'],
            'qualified call' => ['\exec($cmd);'],
            'upper case' => ['SYSTEM($cmd);'],
            'backticks' => ['$out = `id`;'],
            'eval' => ['eval($code);'],
            'include' => ['include $file;'],
            'variable function' => ['$call($argument);'],
            'object manager' => ['\Magento\Framework\App\ObjectManager::getInstance();'],
            'raw sql' => ['$connection->query("DELETE FROM sales_order");'],
            'closing tag' => ['$id = 1; ?>'],
        ];
    }

    public function testAllowsConstructThatWasAlreadyThere(): void
    {
        $this->assertSame([], $this->validate('unlink($old);', 'unlink($new);'));
    }

    public function testAllowsOrdinaryCode(): void
    {
        $this->assertSame([], $this->validate('$id = $product->getRowId();', '$id = $product->getId();'));
    }

    /**
     * @return string[]
     */
    private function validate(string $original, string $newCode): array
    {
        $context = new PatchContext();
        $context->setOriginalCode($original);
        $context->setNewCode($newCode);
        $validator = new ForbiddenCodeValidator();

        $rule = new Rule();

        return $validator->validate($rule, $context);
    }
}
