<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Code;

use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Code\LinkFieldInjector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Adding the link field to made-up classes, and running the result.
 */
final class LinkFieldInjectorTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function supported(): array
    {
        return [
            'empty body' => ['class %s {}'],
            'parent-like names' => ['class %s { protected $metadataPool; public function getLinkField() {} }'],
            'no constructor' => ['class %s { public function a() {} }'],
            'empty constructor' => ['class %s { public function __construct() {} }'],
            'arguments' => ['class %s { public function __construct(\stdClass $a, $b) {} }'],
            'trailing comma' => ['class %s { public function __construct($a,) {} }'],
            'optional argument' => ['class %s { public function __construct($a, array $data = [1, 2]) {} }'],
        ];
    }

    #[DataProvider('supported')]
    public function testTheResultParsesAndTakesThePool(string $template): void
    {
        $name = 'Injected' . bin2hex(random_bytes(4));
        $injector = new LinkFieldInjector();
        $result = $injector->execute("<?php\n" . sprintf($template, $name) . "\n");

        eval(substr($result, strlen('<?php')));
        $constructor = (new \ReflectionClass($name))->getConstructor();
        $names = [];
        foreach ($constructor->getParameters() as $parameter) {
            $names[] = $parameter->getName();
        }

        self::assertContains('migrationMetadataPool', $names);
        self::assertTrue((new \ReflectionClass($name))->hasMethod('getMigrationLinkField'));
        self::assertNotSame('data', $names[count($names) - 2] ?? '');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function lazy(): array
    {
        return [
            'abstract' => ['abstract class %s {}', false],
            'parent constructor' => ['class %s extends \ArrayObject {}', false],
            'asked for' => ['class %s { public function __construct($a) {} }', true],
        ];
    }

    #[DataProvider('lazy')]
    public function testAConstructorThatMustStayIsLeftAlone(string $template, bool $asked): void
    {
        $source = "<?php\n" . sprintf($template, 'Lazy' . bin2hex(random_bytes(4))) . "\n";
        $result = (new LinkFieldInjector())->execute($source, $asked);

        self::assertSame(substr_count($source, '__construct'), substr_count($result, '__construct'));
        self::assertStringContainsString('ObjectManager::getInstance()', $result);
        eval(substr($result, strlen('<?php')));
    }

    public static function refused(): array
    {
        return [
            'no class' => ['function a() {}'],
            'method exists' => ['class A { function getMigrationLinkField($t) {} }'],
        ];
    }

    #[DataProvider('refused')]
    public function testUnsafeCasesAreRefused(string $code): void
    {
        $injector = new LinkFieldInjector();

        $this->expectException(PatchException::class);
        $injector->execute("<?php\n" . $code . "\n");
    }

    public function testAQuotedCallDoesNotCount(): void
    {
        $injector = new LinkFieldInjector();

        self::assertTrue($injector->callsLinkField("'a.' . \$this->getMigrationLinkField(A::class) . ' = ?' => \$id,"));
        self::assertFalse($injector->callsLinkField("'\$this->getMigrationLinkField(A::class) . \" = ?\"' => \$id,"));
        self::assertFalse($injector->callsLinkField('"{$this->other()} getMigrationLinkField" => $id,'));
    }

    public function testStaticFunctionsAreSeen(): void
    {
        $source = "<?php\nclass A {\n    public static function a() {\n        return 1;\n    }\n    function b() {}\n}\n";
        $injector = new LinkFieldInjector();

        self::assertTrue($injector->isStaticContext($source, 4));
        self::assertFalse($injector->isStaticContext($source, 6));
    }

    public function testACallWrittenInsideAStringIsNoticed(): void
    {
        $injector = new LinkFieldInjector();
        $inside = "<?php\n\$q = 'select 1\nwhere a.{\$this->getMigrationLinkField(\\X::class)} = 1';\n";
        $outside = "<?php\n\$q = 'where a.' . \$this->getMigrationLinkField(\\X::class) . ' = 1';\n";

        self::assertTrue($injector->namedInString($inside));
        self::assertFalse($injector->namedInString($outside));
    }
}
