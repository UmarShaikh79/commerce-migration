<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Handover;

use CommerceMigration\Data\Handover\Draft;
use CommerceMigration\Data\Handover\Note;
use CommerceMigration\Data\Handover\Question;
use CommerceMigration\Data\Handover\Record;

/**
 * Between the data objects and what is written in the files.
 */
class HandoverMapper
{
    public function toRecord(array $values): Record
    {
        $record = new Record();
        $record->setQuestions(array_map([$this, 'toQuestion'], array_values((array) ($values['questions'] ?? []))));
        $record->setNotes(array_map([$this, 'toNote'], array_values((array) ($values['notes'] ?? []))));

        return $record;
    }

    public function fromRecord(Record $record): array
    {
        return [
            'questions' => array_map([$this, 'fromQuestion'], $record->getQuestions()),
            'notes' => array_map([$this, 'fromNote'], $record->getNotes()),
        ];
    }

    public function toDraft(array $values): Draft
    {
        return (new Draft())
            ->setQuestion((string) ($values['question'] ?? ''))
            ->setAnswer((array) ($values['answer'] ?? []))
            ->setQuotes((array) ($values['quotes'] ?? []))
            ->setModel((string) ($values['model'] ?? ''))
            ->setPromptHash((string) ($values['prompt_hash'] ?? ''))
            ->setExplanation((array) ($values['explanation'] ?? []))
            ->setSource((string) ($values['source'] ?? ''));
    }

    public function fromDraft(Draft $draft): array
    {
        return [
            'question' => $draft->getQuestion(),
            'answer' => $draft->getAnswer(),
            'quotes' => $draft->getQuotes(),
            'model' => $draft->getModel(),
            'prompt_hash' => $draft->getPromptHash(),
            'explanation' => $draft->getExplanation(),
            'source' => $draft->getSource(),
        ];
    }

    private function toQuestion(array $row): Question
    {
        return (new Question())
            ->setId((string) ($row['id'] ?? ''))
            ->setStep((string) ($row['step'] ?? ''))
            ->setFound((string) ($row['found'] ?? ''))
            ->setFacts((array) ($row['facts'] ?? []))
            ->setAnswerGoesTo((string) ($row['answer_goes_to'] ?? ''))
            ->setState((string) ($row['state'] ?? 'open'))
            ->setBy((string) ($row['by'] ?? ''))
            ->setAt((string) ($row['at'] ?? ''))
            ->setReason((string) ($row['reason'] ?? ''));
    }

    private function fromQuestion(Question $question): array
    {
        return array_filter([
            'id' => $question->getId(),
            'step' => $question->getStep(),
            'found' => $question->getFound(),
            'facts' => $question->getFacts(),
            'answer_goes_to' => $question->getAnswerGoesTo(),
            'state' => $question->getState(),
            'by' => $question->getBy(),
            'at' => $question->getAt(),
            'reason' => $question->getReason(),
        ], static fn (mixed $value): bool => $value !== '');
    }

    private function toNote(array $row): Note
    {
        return (new Note())
            ->setStep((string) ($row['step'] ?? ''))
            ->setFound((string) ($row['found'] ?? ''))
            ->setFacts((array) ($row['facts'] ?? []));
    }

    private function fromNote(Note $note): array
    {
        return ['step' => $note->getStep(), 'found' => $note->getFound(), 'facts' => $note->getFacts()];
    }
}
