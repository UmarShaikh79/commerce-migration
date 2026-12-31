<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Test\Unit\Validator;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\Config;
use CommerceMigration\NegotiableQuote\Validator\AttachmentValidator;
use Magento\Framework\Filesystem\Io\File as Io;
use PHPUnit\Framework\TestCase;

/**
 * Which files are refused.
 */
class AttachmentValidatorTest extends TestCase
{
    public function testRefusesAnUnlistedKindAndATooLargeFile(): void
    {
        $config = $this->createStub(Config::class);
        $config->method('fileFormats')->willReturn(['pdf']);
        $config->method('maximumFileSize')->willReturn(1.0);
        $validator = new AttachmentValidator($config, new Io());
        $validator->assertAllowed([['name' => 'a.PDF', 'content' => 'x']]);

        $refused = 0;
        foreach ([['a.php', 'x'], ['a.pdf', ''], ['a.pdf', str_repeat('x', 1048577)]] as [$name, $content]) {
            try {
                $validator->assertAllowed([['name' => $name, 'content' => $content]]);
            } catch (QuoteException $exception) {
                $refused++;
            }
        }

        self::assertSame(3, $refused);
    }
}
