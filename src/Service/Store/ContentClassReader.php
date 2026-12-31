<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Store;

/**
 * Class names that CMS content asks for with a block or widget directive.
 */
class ContentClassReader
{
    private const DIRECTIVE = '/\{\{(?:block|widget)\s[^}]*?\b(?:class|type)=(?:"|&quot;)([A-Za-z0-9_\\\\]+)/';

    /**
     * @param string[] $contents
     * @return string[]
     */
    public function execute(array $contents): array
    {
        $classes = [];
        foreach ($contents as $content) {
            preg_match_all(self::DIRECTIVE, $content, $matches);
            foreach ($matches[1] as $class) {
                $classes[ltrim(str_replace('\\\\', '\\', $class), '\\')] = true;
            }
        }

        return array_keys($classes);
    }
}
