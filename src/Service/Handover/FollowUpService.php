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
use CommerceMigration\Exception\ModelException;
use CommerceMigration\Service\Ai\ModelClientInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Answers a question about a draft from the same code lines. It never changes the draft.
 */
class FollowUpService
{
    private const PREFIX = 'company.status.';
    private const MAX_QUESTION = 500;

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
     * @param Draft $draft
     * @param string $question
     * @return array explanation, quotes that exist, and how many did not; or error with the reason.
     */
    public function execute(string $statusFile, Draft $draft, string $question): array
    {
        if (!is_dir($draft->getSource())) {
            return ['error' => 'The old project of this draft is not there any more.'];
        }

        $status = (int) substr($draft->getQuestion(), strlen(self::PREFIX));
        $excerpts = $this->excerpts->execute($draft->getSource(), $status);
        $asked = mb_substr($question, 0, self::MAX_QUESTION);
        try {
            $reply = json_decode((string) $this->model->complete(
                $draft->getModel(),
                $this->prompt->getFollowUpSystemPrompt(),
                $this->prompt->buildFollowUpPrompt($status, $excerpts, $draft->getAnswer(), $asked),
                $this->prompt->getFollowUpSchema()
            )->getContent(), true);
        } catch (ModelException $exception) {
            return ['error' => $exception->getMessage()];
        }

        if (!is_array($reply)) {
            return ['error' => 'The reply is not a JSON object.'];
        }

        $given = is_array($reply['quotes'] ?? null) ? $reply['quotes'] : [];
        $proven = $this->check->provenQuotes($given, $excerpts);
        $answer = [
            'explanation' => (new ExplanationLimits())->execute($reply),
            'quotes' => $proven,
            'unproven' => count($given) - count($proven),
        ];
        $this->keep($statusFile, $draft, $asked, $answer);

        return $answer;
    }

    private function keep(string $statusFile, Draft $draft, string $question, array $answer): void
    {
        $file = $this->store->draftFile($statusFile, $draft->getQuestion()) . '.asked';
        file_put_contents($file, Yaml::dump([['question' => $question] + $answer], 6, 4), FILE_APPEND);
    }
}
