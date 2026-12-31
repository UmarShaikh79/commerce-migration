<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Safety;

use CommerceMigration\Service\Safety\OutsideAddress;
use CommerceMigration\Service\Safety\ScriptRule;
use PHPUnit\Framework\TestCase;

/**
 * Page and block content loses outside scripts, plain or Page Builder encoded, and keeps the rest.
 */
final class ScriptCleanTest extends TestCase
{
    public function testOnlyOutsideScriptsGo(): void
    {
        $rule = new ScriptRule(new OutsideAddress(), ['code.jquery.com']);
        $library = '<script src="https://code.jquery.com/x.js"></script>';
        $tracker = '<script src="https://track.acme.com/t.js"></script>';
        $link = '<a href="https://acme.com">us</a>';

        self::assertSame($link . $library, $rule->clean($link . $tracker . $library));
        self::assertSame($link, $rule->clean($link . htmlspecialchars($tracker)));
        self::assertSame(htmlspecialchars($library), $rule->clean(htmlspecialchars($library)));
    }
}
