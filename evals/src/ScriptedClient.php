<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Evals;

use CommerceMigration\Data\ModelReply;
use CommerceMigration\Service\Ai\ModelClientInterface;

/**
 * Stands in for the model with a reply written in the case, to prove the checks themselves.
 */
final class ScriptedClient implements ModelClientInterface
{
    /** @var array<string, mixed> */
    private array $reply;

    /**
     * @param array<string, mixed> $reply
     */
    public function __construct(array $reply)
    {
        $this->reply = $reply;
    }

    public function complete(string $model, string $system, string $user, array $schema): ModelReply
    {
        $reply = new ModelReply();
        $reply->setContent((string) json_encode($this->pick($user)));

        return $reply;
    }

    /**
     * A case with several places lists one reply each, found by a piece of the marked lines.
     *
     * @return array<string, mixed>
     */
    private function pick(string $user): array
    {
        if (!isset($this->reply['places'])) {
            return $this->reply;
        }

        $marked = (string) substr($user, (int) strrpos($user, 'MARKED LINES '));
        foreach ($this->reply['places'] as $place) {
            if (str_contains($marked, $place['for'])) {
                unset($place['for']);

                return $place;
            }
        }

        return ['status' => 'cannot_do', 'reason' => 'no known answer', 'new_code' => ''];
    }
}
