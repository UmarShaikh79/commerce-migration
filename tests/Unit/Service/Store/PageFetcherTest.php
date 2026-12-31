<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Store;

use CommerceMigration\Service\Store\PageFetcher;
use PHPUnit\Framework\TestCase;

/**
 * Redirects on this machine are followed; one that leaves it is reported and not opened.
 */
final class PageFetcherTest extends TestCase
{
    private const ROUTER = <<<'ROUTER'
<?php
$redirects = [
    '/moved' => '/page',
    '/folder/relative' => 'page',
    '/away' => 'http://shop.example.com/',
    '/protocol' => '//shop.example.com/',
    '/file' => 'file:///etc/hosts',
    '/loop' => '/loop',
];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (isset($redirects[$path])) {
    header('Location: ' . $redirects[$path], true, 302);
    return;
}

http_response_code(in_array($path, ['/page', '/folder/page'], true) ? 200 : 404);
echo 'A page';
ROUTER;

    private static string $router;

    private static string $address;

    /** @var resource */
    private static $server;

    public static function setUpBeforeClass(): void
    {
        self::$router = sys_get_temp_dir() . '/router-' . bin2hex(random_bytes(4)) . '.php';
        file_put_contents(self::$router, self::ROUTER);

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        self::$address = $name;

        $null = ['file', '/dev/null', 'w'];
        self::$server = proc_open([PHP_BINARY, '-S', $name, self::$router], [1 => $null, 2 => $null], $pipes);
        for ($attempt = 0; $attempt < 100; $attempt++) {
            if (@file_get_contents('http://' . $name . '/page') !== false) {
                return;
            }

            usleep(50000);
        }

        self::fail('The test server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$server);
        proc_close(self::$server);
        unlink(self::$router);
    }

    public function testARedirectOnThisMachineIsFollowed(): void
    {
        self::assertSame('', $this->problem('/moved'));
        self::assertSame('', $this->problem('/folder/relative'));
    }

    public function testARedirectAwayIsReported(): void
    {
        self::assertSame('redirects away from this machine, to http://shop.example.com/', $this->problem('/away'));
        self::assertSame('redirects away from this machine, to http://shop.example.com/', $this->problem('/protocol'));
        self::assertSame('redirects away from this machine, to file:///etc/hosts', $this->problem('/file'));
    }

    public function testEndlessRedirectsStop(): void
    {
        self::assertSame('redirects more than 5 times', $this->problem('/loop'));
    }

    public function testAnErrorIsStillReported(): void
    {
        self::assertStringStartsWith('answered ', $this->problem('/missing'));
    }

    private function problem(string $path): string
    {
        return (new PageFetcher())->problem('http://' . self::$address . $path);
    }
}
