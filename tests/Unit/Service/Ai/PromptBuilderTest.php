<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Ai;

use CommerceMigration\Data\Finding;
use CommerceMigration\Data\Rule;
use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Service\Ai\PromptBuilder;
use CommerceMigration\Service\Ai\SecretRedactor;
use CommerceMigration\Service\Patch\LineRange;
use PHPUnit\Framework\TestCase;

class PromptBuilderTest extends TestCase
{
    private const SOURCE = "<?php\n\$password = 'hunter2';\n\$id = 1;\n";

    public function testSecretsOutsideTheTargetAreMasked(): void
    {
        $prompt = $this->build(3);

        $this->assertStringNotContainsString('hunter2', $prompt);
        $this->assertStringContainsString(SecretRedactor::MASK, $prompt);
    }

    public function testSecretInTheTargetGoesToAPerson(): void
    {
        $this->expectException(BoundaryException::class);

        $this->build(2);
    }

    private function build(int $line): string
    {
        $finding = new Finding();
        $finding->setFile('app/code/Acme/A.php');
        $finding->setStartLine($line);
        $finding->setEndLine($line);
        $redactor = new SecretRedactor();
        $lineRange = new LineRange();
        $builder = new PromptBuilder($redactor, $lineRange);
        $rule = new Rule();

        return $builder->buildUserPrompt($rule, $finding, self::SOURCE);
    }
}
