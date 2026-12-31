<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Ai;

use CommerceMigration\Data\ModelReply;
use CommerceMigration\Exception\ModelException;

/**
 * Calls a model served by Ollama on this machine.
 */
class OllamaClient implements ModelClientInterface
{
    private const TIMEOUT_SECONDS = 600;
    private const CONTEXT_TOKENS = 8192;
    private const MAX_OUTPUT_TOKENS = 2048;
    private const NO_SCHEMA_ERROR = 'structured output is unavailable';

    /** @var \CommerceMigration\Service\Ai\LocalEndpointGuard */
    private LocalEndpointGuard $guard;

    /** @var string */
    private string $baseUrl;

    public function __construct(LocalEndpointGuard $guard, string $baseUrl = 'http://127.0.0.1:11434')
    {
        $guard->assertLocalUrl($baseUrl);
        $this->guard = $guard;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function complete(string $model, string $system, string $user, array $schema): ModelReply
    {
        $this->guard->assertLocalName($model);
        $this->guard->assertLocalDetails($this->post('/api/show', ['model' => $model]));

        $messages = [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ];
        $options = [
            'temperature' => 0,
            'seed' => 1,
            'num_ctx' => self::CONTEXT_TOKENS,
            'num_predict' => self::MAX_OUTPUT_TOKENS,
        ];
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'format' => $schema,
            'options' => $options,
            'think' => false,
            'stream' => false,
        ];
        $body = $this->chat($payload);

        $reply = new ModelReply();
        $reply->setContent((string) ($body['message']['content'] ?? ''));
        $reply->setPromptTokens((int) ($body['prompt_eval_count'] ?? 0));
        $reply->setOutputTokens((int) ($body['eval_count'] ?? 0));

        return $reply;
    }

    /**
     * Retries without the schema when the runtime cannot enforce it. The reply is still validated.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function chat(array $payload): array
    {
        try {
            return $this->post('/api/chat', $payload);
        } catch (ModelException $exception) {
            if (!str_contains($exception->getMessage(), self::NO_SCHEMA_ERROR)) {
                throw $exception;
            }
        }

        unset($payload['format']);

        return $this->post('/api/chat', $payload);
    }

    /**
     * A request that cannot be written is one unanswered place, not the end of the run.
     */
    private function encode(array $payload): string
    {
        try {
            return json_encode($payload, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new ModelException('The request could not be written: ' . $exception->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function post(string $path, array $payload): array
    {
        $http = [
            'method' => 'POST',
            'header' => 'Content-Type: application/json',
            'content' => $this->encode($payload),
            'timeout' => self::TIMEOUT_SECONDS,
            'follow_location' => 0,
            'ignore_errors' => true,
        ];
        $context = stream_context_create(['http' => $http]);
        $response = @file_get_contents($this->baseUrl . $path, false, $context);
        if ($response === false) {
            throw new ModelException('Ollama did not answer on ' . $this->baseUrl);
        }

        $body = json_decode($response, true);
        if (!is_array($body)) {
            throw new ModelException('Ollama returned something that is not JSON.');
        }

        if (isset($body['error'])) {
            throw new ModelException('Ollama error: ' . $body['error']);
        }

        return $body;
    }
}
