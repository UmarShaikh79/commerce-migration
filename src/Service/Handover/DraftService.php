<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Handover;

use CommerceMigration\Data\Handover\Draft;
use CommerceMigration\Data\Handover\Question;
use CommerceMigration\Exception\ModelException;
use CommerceMigration\Service\Ai\ModelClientInterface;

/**
 * Asks the local model about one open company status and keeps the reply only when it passes every check.
 */
class DraftService
{
    private const PREFIX = 'company.status.';

    private ModelClientInterface $model;

    private StatusExcerpts $excerpts;

    private StatusPrompt $prompt;

    private DraftCheck $check;

    private HandoverStore $store;

    public function __construct(
        ModelClientInterface $model,
        StatusExcerpts $excerpts,
        StatusPrompt $prompt,
        DraftCheck $check,
        HandoverStore $store
    ) {
        $this->model = $model;
        $this->excerpts = $excerpts;
        $this->prompt = $prompt;
        $this->check = $check;
        $this->store = $store;
    }

    /**
     * @param string $statusFile
     * @param Question $question
     * @param string $source The old project.
     * @param string $model
     * @return string Why the question stays open, or nothing when a draft was written.
     */
    public function execute(string $statusFile, Question $question, string $source, string $model): string
    {
        if (!str_starts_with($question->getId(), self::PREFIX)) {
            return $this->leave($statusFile, $question, 'No draft is made for this kind of question yet.');
        }

        $status = (int) substr($question->getId(), strlen(self::PREFIX));
        $excerpts = $this->excerpts->execute($source, $status);
        if ($excerpts === []) {
            return $this->leave($statusFile, $question, 'No code in the project declares this status.');
        }

        $system = $this->prompt->getSystemPrompt();
        $user = $this->prompt->buildUserPrompt($status, $excerpts);
        try {
            $schema = $this->prompt->getSchema();
            $content = (string) $this->model->complete($model, $system, $user, $schema)->getContent();
        } catch (ModelException $exception) {
            return $this->leave($statusFile, $question, $exception->getMessage());
        }

        $reply = json_decode($content, true);
        if (!is_array($reply)) {
            return $this->leave($statusFile, $question, 'The reply is not a JSON object.');
        }

        $reason = $this->check->execute($reply, $status, $excerpts);
        if ($reason !== '') {
            return $this->leave($statusFile, $question, $reason);
        }

        $quotes = $reply['quotes'];
        $explanation = (new ExplanationLimits())->execute($reply);
        $reply = array_intersect_key($reply, array_flip(['label', 'can_login', 'can_order']));
        $this->store->saveDraft($statusFile, (new Draft())
            ->setQuestion($question->getId())
            ->setAnswer($reply)
            ->setQuotes($quotes)
            ->setExplanation($explanation)
            ->setSource($source)
            ->setModel($model)
            ->setPromptHash(hash('sha256', $system . $user)));
        $this->store->update($statusFile, $question->setState(HandoverStore::DRAFTED)->setReason(''));

        return '';
    }

    private function leave(string $statusFile, Question $question, string $reason): string
    {
        $this->store->update($statusFile, $question->setState(HandoverStore::OPEN)->setReason($reason));

        return $reason;
    }
}
