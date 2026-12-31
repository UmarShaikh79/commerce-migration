<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The documents point only at things that exist, and every design page can be reached from the index.
 */
class DocumentationLinksTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    public function testEveryLinkAndHeadingExists(): void
    {
        $broken = [];
        foreach ($this->documents() as $file) {
            preg_match_all('/\]\(([^)\s]+)\)/', (string) file_get_contents($file), $links);
            foreach ($links[1] as $link) {
                if (preg_match('/^[a-z]+:/', $link) === 1) {
                    continue;
                }

                [$path, $anchor] = array_pad(explode('#', $link, 2), 2, '');
                $target = $path === '' ? $file : dirname($file) . '/' . $path;
                if (!file_exists($target)) {
                    $broken[] = $file . ' -> ' . $link;

                    continue;
                }

                if ($anchor !== '' && !in_array($anchor, $this->anchors($target), true)) {
                    $broken[] = $file . ' -> ' . $link;
                }
            }
        }

        self::assertSame([], $broken);
    }

    public function testEveryDesignPageIsInTheIndex(): void
    {
        $index = (string) file_get_contents(self::ROOT . '/docs/README.md');
        foreach (glob(self::ROOT . '/docs/areas/*.md') as $page) {
            self::assertStringContainsString('areas/' . basename($page), $index);
        }
    }

    public function testEveryRuleNamedInAPageExists(): void
    {
        $rules = [];
        $areas = [];
        foreach (glob(self::ROOT . '/rules/*/*.yaml') as $file) {
            preg_match('/^id: *(\S+)/m', (string) file_get_contents($file), $id);
            $rules[$id[1]] = true;
            $areas[strstr($id[1], '.', true)] = true;
        }

        $unknown = [];
        $pattern = '/`((?:' . implode('|', array_keys($areas)) . ')\.[a-z_]+\.[a-z_.]+)`/';
        foreach ($this->documents() as $file) {
            preg_match_all($pattern, (string) file_get_contents($file), $named);
            foreach (array_diff($named[1], array_keys($rules)) as $name) {
                $unknown[] = $file . ': ' . $name;
            }
        }

        self::assertSame([], $unknown);
    }

    public function testTheSummaryCountsMatchTheComponents(): void
    {
        $readme = (string) file_get_contents(self::ROOT . '/README.md');
        $components = (string) file_get_contents(self::ROOT . '/docs/components.yaml');
        $verified = substr_count($components, 'status: verified,');
        $built = substr_count($components, 'status: built,');
        $partly = substr_count($components, 'status: page_approved,');

        self::assertStringContainsString(($verified + $built + $partly) . ' Commerce features rebuilt', $readme);
        self::assertStringContainsString('| ' . $verified . ' features | Compared side by side', $readme);
        self::assertStringContainsString('| ' . $built . ' more features |', $readme);
        $are = $partly === 1 ? ' feature is' : ' features are';
        if ($partly === 0) {
            self::assertStringNotContainsString('**partly built**', $readme);

            return;
        }

        self::assertStringContainsString('- ' . $partly . $are . ' **partly built**', $readme);
    }

    /**
     * @return string[]
     */
    private function documents(): array
    {
        return array_merge(
            glob(self::ROOT . '/*.md'),
            glob(self::ROOT . '/docs/*.md'),
            glob(self::ROOT . '/docs/*/*.md')
        );
    }

    /**
     * @return string[] The anchors of the headings, written as GitHub writes them.
     */
    private function anchors(string $file): array
    {
        preg_match_all('/^#+\s+(.*)$/m', (string) file_get_contents($file), $headings);

        return array_map(static function (string $heading): string {
            $plain = strtolower(str_replace('`', '', trim($heading)));

            return str_replace(' ', '-', (string) preg_replace('/[^\w\- ]/u', '', $plain));
        }, $headings[1]);
    }
}
