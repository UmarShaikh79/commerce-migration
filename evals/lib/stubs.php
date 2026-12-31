<?php
/**
 * Just enough of the store to run a patched class and see which column names it sends.
 *
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace Magento\Framework\EntityManager {

    class MetadataPool
    {
        public static bool $commerce = false;

        private const OPEN_KEYS = [
            'Magento\Catalog\Api\Data\ProductInterface' => 'entity_id',
            'Magento\Catalog\Api\Data\CategoryInterface' => 'entity_id',
            'Magento\Cms\Api\Data\PageInterface' => 'page_id',
            'Magento\Cms\Api\Data\BlockInterface' => 'block_id',
            'Magento\SalesRule\Api\Data\RuleInterface' => 'rule_id',
            'Magento\CatalogRule\Api\Data\RuleInterface' => 'rule_id',
        ];

        public function getMetadata(string $type): object
        {
            $open = self::OPEN_KEYS[ltrim($type, '\\')] ?? 'unknown_type';
            $field = self::$commerce ? 'row_id' : $open;

            return new class ($field) {
                public function __construct(private string $field)
                {
                }

                public function getLinkField(): string
                {
                    return $this->field;
                }
            };
        }
    }
}

namespace Magento\Framework\App {

    class ObjectManager
    {
        public static function getInstance(): self
        {
            return new self();
        }

        public function get(string $type): object
        {
            $class = ltrim($type, '\\');

            return new $class();
        }
    }
}

namespace Magento\Framework\App\Helper {

    abstract class AbstractHelper
    {
        public function __construct($context = null)
        {
        }
    }
}

namespace CommerceMigration\Evals\Check {

    use Magento\Framework\EntityManager\MetadataPool;

    /**
     * Answers every call with itself and keeps the text it was given.
     */
    class Recorder
    {
        /** @var string[] */
        public array $words = [];

        public function __call(string $name, array $arguments): self
        {
            $this->keep($arguments);

            return $this;
        }

        private function keep(array $values): void
        {
            foreach ($values as $key => $value) {
                if (is_string($key)) {
                    $this->words[] = $key;
                }

                if (is_array($value)) {
                    $this->keep($value);
                    continue;
                }

                if (is_string($value)) {
                    $this->words[] = $value;
                }
            }
        }
    }

    /**
     * Calls the method as on both editions and compares the text sent to the database.
     *
     * @param callable $call Gets the object and a recorder.
     * @param string[] $expected With "{name}" where a link field belongs.
     * @param array<string, string> $openKeys Name => the key column on Open Source.
     */
    function expectWords(string $file, string $class, callable $call, array $expected, array $openKeys): void
    {
        require $file;
        foreach ([true, false] as $commerce) {
            MetadataPool::$commerce = $commerce;
            $recorder = new Recorder();
            $call(build($class, $recorder), $recorder);
            $wanted = $expected;
            foreach ($openKeys as $name => $openKey) {
                $wanted = str_replace('{' . $name . '}', $commerce ? 'row_id' : $openKey, $wanted);
            }

            if ($recorder->words !== $wanted) {
                $edition = $commerce ? 'Commerce' : 'Open Source';
                echo 'On ' . $edition . ' expected ' . json_encode($wanted) . ', got ' . json_encode($recorder->words);
                exit(1);
            }
        }
    }

    function build(string $class, Recorder $recorder): object
    {
        $constructor = (new \ReflectionClass($class))->getConstructor();
        $arguments = [];
        foreach ($constructor?->getParameters() ?? [] as $parameter) {
            $isPool = (string) $parameter->getType() === MetadataPool::class;
            $arguments[] = $isPool ? new MetadataPool() : $recorder;
        }

        return new $class(...$arguments);
    }
}
