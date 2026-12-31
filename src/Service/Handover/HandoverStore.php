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
use CommerceMigration\Data\Handover\Note;
use CommerceMigration\Data\Handover\Question;
use CommerceMigration\Data\Handover\Record;
use CommerceMigration\Mapper\Handover\HandoverMapper;
use Symfony\Component\Yaml\Yaml;

/**
 * The record next to the stage record, and the drafts beside it. Code writes the record; the model never does.
 */
class HandoverStore
{
    public const OPEN = 'open';
    public const DRAFTED = 'drafted';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    private const FILE = 'handover.yaml';
    private const DRAFTS = 'handover-drafts';

    private HandoverMapper $mapper;

    public function __construct(HandoverMapper $mapper)
    {
        $this->mapper = $mapper;
    }

    public function read(string $statusFile): Record
    {
        return $this->mapper->toRecord($this->load($this->path($statusFile)));
    }

    /**
     * Replaces what a step wrote before. An answer a person gave stays.
     *
     * @param string $statusFile
     * @param string $step
     * @param Question[] $questions
     * @param Note[] $notes
     */
    public function replaceStep(string $statusFile, string $step, array $questions, array $notes = []): void
    {
        $record = $this->read($statusFile);
        $decided = [];
        $kept = [];
        foreach ($record->getQuestions() as $question) {
            if ($question->getStep() !== $step) {
                $kept[] = $question;
                continue;
            }

            if (in_array($question->getState(), [self::APPROVED, self::REJECTED], true)) {
                $decided[$question->getId()] = $question;
            }
        }

        $fresh = [];
        foreach ($questions as $question) {
            $fresh[$question->getId()] = $question->setStep($step)->setState(self::OPEN);
        }

        $record->setQuestions([...$kept, ...array_values(array_replace($fresh, $decided))]);
        $others = array_filter($record->getNotes(), static fn (Note $note): bool => $note->getStep() !== $step);
        $record->setNotes([...array_values($others), ...$notes]);
        $this->write($statusFile, $record);
    }

    /**
     * @return Question|null The question with this id.
     */
    public function question(string $statusFile, string $id): ?Question
    {
        foreach ($this->read($statusFile)->getQuestions() as $question) {
            if ($question->getId() === $id) {
                return $question;
            }
        }

        return null;
    }

    public function update(string $statusFile, Question $changed): void
    {
        $record = $this->read($statusFile);
        $record->setQuestions(array_map(
            static fn (Question $question): Question => $question->getId() === $changed->getId() ? $changed : $question,
            $record->getQuestions()
        ));
        $this->write($statusFile, $record);
    }

    public function draftFile(string $statusFile, string $id): string
    {
        return dirname($statusFile) . '/' . self::DRAFTS . '/' . preg_replace('/[^A-Za-z0-9._-]/', '_', $id) . '.yaml';
    }

    public function saveDraft(string $statusFile, Draft $draft): string
    {
        $file = $this->draftFile($statusFile, $draft->getQuestion());
        $this->put($file, $this->mapper->fromDraft($draft));

        return $file;
    }

    public function readDraft(string $statusFile, string $id): ?Draft
    {
        $values = $this->load($this->draftFile($statusFile, $id));

        return $values === [] ? null : $this->mapper->toDraft($values);
    }

    public function path(string $statusFile): string
    {
        return dirname($statusFile) . '/' . self::FILE;
    }

    private function write(string $statusFile, Record $record): void
    {
        $this->put($this->path($statusFile), $this->mapper->fromRecord($record));
    }

    private function load(string $file): array
    {
        return is_file($file) ? (array) Yaml::parseFile($file) : [];
    }

    private function put(string $file, array $values): void
    {
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }

        file_put_contents($file . '.new', Yaml::dump($values, 6, 4));
        rename($file . '.new', $file);
    }
}
