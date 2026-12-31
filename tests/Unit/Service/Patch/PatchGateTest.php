<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Patch;

use CommerceMigration\Data\Finding;
use CommerceMigration\Data\Proposal;
use CommerceMigration\Mapper\RuleMapper;
use CommerceMigration\Service\Patch\LineRange;
use CommerceMigration\Service\Patch\PatchGate;
use CommerceMigration\Service\Rule\RuleLoader;
use CommerceMigration\Validator\ForbiddenCodeValidator;
use CommerceMigration\Validator\ResidueValidator;
use CommerceMigration\Validator\SizeValidator;
use CommerceMigration\Validator\SyntaxValidator;
use PHPUnit\Framework\TestCase;

/**
 * A proposed change on made-up code goes through every check.
 */
final class PatchGateTest extends TestCase
{
    private const SOURCE = "<?php\n\n\$select->where('e.row_id = ?', \$id);\n";

    public function testGoodChangePasses(): void
    {
        self::assertSame([], $this->check("\$select->where('e.entity_id = ?', \$id);"));
    }

    public function testLeftoverStagingKeyIsRejected(): void
    {
        self::assertNotSame([], $this->check("\$select->where('main.row_id = ?', \$id);"));
    }

    public function testBrokenSyntaxIsRejected(): void
    {
        self::assertNotSame([], $this->check('((('));
    }

    public function testDeletingTheLinesIsRejected(): void
    {
        self::assertNotSame([], $this->check(''));
    }

    /**
     * @return string[]
     */
    private function check(string $newCode): array
    {
        $ruleMapper = new RuleMapper();
        $loader = new RuleLoader($ruleMapper);
        $rule = $loader->load(dirname(__DIR__, 4) . '/rules/code/link_field.yaml');

        $finding = new Finding();
        $finding->setStartLine(3);
        $finding->setEndLine(3);

        $proposal = new Proposal();
        $proposal->setNewCode($newCode);

        $sizeValidator = new SizeValidator();
        $forbiddenCodeValidator = new ForbiddenCodeValidator();
        $residueValidator = new ResidueValidator();
        $syntaxValidator = new SyntaxValidator();
        $validators = [$sizeValidator, $forbiddenCodeValidator, $residueValidator, $syntaxValidator];
        $lineRange = new LineRange();
        $gate = new PatchGate($validators, $lineRange);

        return $gate->check($rule, $finding, self::SOURCE, $proposal);
    }
}
