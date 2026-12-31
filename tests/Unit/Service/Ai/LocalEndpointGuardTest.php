<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Ai;

use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Service\Ai\LocalEndpointGuard;
use CommerceMigration\Service\Ai\OllamaClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LocalEndpointGuardTest extends TestCase
{
    #[DataProvider('remoteAddresses')]
    public function testClientRefusesNonLocalAddress(string $url): void
    {
        $guard = new LocalEndpointGuard();
        $this->expectException(BoundaryException::class);

        new OllamaClient($guard, $url);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function remoteAddresses(): array
    {
        return [
            'public host' => ['http://example.com:11434'],
            'lan address' => ['http://192.168.1.20:11434'],
            'lookalike' => ['http://localhost.example.com:11434'],
            'user info' => ['http://localhost@example.com'],
            'https' => ['https://127.0.0.1:11434'],
        ];
    }

    public function testRefusesCloudModelName(): void
    {
        $guard = new LocalEndpointGuard();
        $this->expectException(BoundaryException::class);

        $guard->assertLocalName('gpt-oss:120b-cloud');
    }

    public function testRefusesModelServedRemotely(): void
    {
        $guard = new LocalEndpointGuard();
        $this->expectException(BoundaryException::class);

        $guard->assertLocalDetails(['remote_host' => 'https://ollama.com']);
    }

    public function testAcceptsLocalModel(): void
    {
        $guard = new LocalEndpointGuard();
        $guard->assertLocalUrl('http://127.0.0.1:11434');
        $guard->assertLocalName('qwen3.5:9b');
        $guard->assertLocalDetails(['details' => []]);

        $this->expectNotToPerformAssertions();
    }
}
