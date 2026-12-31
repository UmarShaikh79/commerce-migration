<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\Data\Code\PatchProposal;
use CommerceMigration\Data\Finding;
use CommerceMigration\Data\PatchContext;
use CommerceMigration\Data\Rule;
use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Exception\ModelException;
use CommerceMigration\Exception\PatchException;
use CommerceMigration\Mapper\ProposalMapper;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Ai\PromptBuilder;
use CommerceMigration\Service\Patch\LineRange;
use CommerceMigration\Service\Patch\PatchGate;
use CommerceMigration\Service\Patch\PathGuard;
use CommerceMigration\Validator\SyntaxValidator;

/**
 * Asks the local model for a change at each marked place. Nothing is applied to the project.
 */
class PatchProposalService
{
    public const PROPOSED = 'proposed';
    public const FOR_A_PERSON = 'for_a_person';

    /** After this many unanswered requests in a row the model is not asked again. */
    private const MAX_UNANSWERED = 3;

    /** A rejected answer is sent back once with the reason; after that the case goes to a person. */
    private const MAX_ATTEMPTS = 2;

    private const RULES = ['custom.key.link_field', 'custom.setup.patch'];

    /** Larger prompts would be cut off by the model's context without any error. */
    private const MAX_PROMPT_CHARACTERS = 20000;
    public const HELD = '-held';

    /** @var \CommerceMigration\Service\Patch\PathGuard */
    private PathGuard $pathGuard;

    /** @var \CommerceMigration\Service\Ai\PromptBuilder */
    private PromptBuilder $promptBuilder;

    /** @var \CommerceMigration\Service\Ai\ModelClientInterface */
    private ModelClientInterface $modelClient;

    /** @var \CommerceMigration\Mapper\ProposalMapper */
    private ProposalMapper $proposalMapper;

    /** @var \CommerceMigration\Service\Patch\PatchGate */
    private PatchGate $patchGate;

    /** @var \CommerceMigration\Service\Patch\LineRange */
    private LineRange $lineRange;

    /** @var \CommerceMigration\Validator\SyntaxValidator */
    private SyntaxValidator $syntaxValidator;

    /** @var \CommerceMigration\Service\Code\DiffWriter */
    private DiffWriter $diffWriter;

    /** @var \CommerceMigration\Service\Code\LinkFieldInjector */
    private LinkFieldInjector $injector;

    /** @var \CommerceMigration\Service\Code\LinkFieldSafety */
    private LinkFieldSafety $safety;

    /** @var \CommerceMigration\Service\Code\SourceEncoding */
    private SourceEncoding $encoding;

    public function __construct(
        PathGuard $pathGuard,
        PromptBuilder $promptBuilder,
        ModelClientInterface $modelClient,
        ProposalMapper $proposalMapper,
        PatchGate $patchGate,
        LineRange $lineRange,
        SyntaxValidator $syntaxValidator,
        DiffWriter $diffWriter,
        LinkFieldInjector $injector,
        LinkFieldSafety $safety,
        SourceEncoding $encoding
    ) {
        $this->pathGuard = $pathGuard;
        $this->promptBuilder = $promptBuilder;
        $this->modelClient = $modelClient;
        $this->proposalMapper = $proposalMapper;
        $this->patchGate = $patchGate;
        $this->lineRange = $lineRange;
        $this->syntaxValidator = $syntaxValidator;
        $this->diffWriter = $diffWriter;
        $this->injector = $injector;
        $this->safety = $safety;
        $this->encoding = $encoding;
    }

    /**
     * @param string $root
     * @param Assessment $assessment
     * @param Rule $rule
     * @param string $model
     * @param int $limit Most places sent to the model in this run.
     * @param string $patchDir
     * @return PatchProposal[]
     */
    public function execute(
        string $root,
        Assessment $assessment,
        Rule $rule,
        string $model,
        int $limit,
        string $patchDir
    ): array {
        $proposals = [];
        $asked = 0;
        $unanswered = 0;
        foreach ($this->places($assessment) as $file => $ranges) {
            $accepted = [];
            $open = 0;
            $blocker = $this->safety->classProblem($root, (string) $file);
            foreach ($ranges as $finding) {
                if ($blocker !== '') {
                    $open++;
                    $proposals[] = $this->record($finding, $blocker);
                    continue;
                }

                if ($unanswered >= self::MAX_UNANSWERED) {
                    $open++;
                    $proposals[] = $this->record($finding, 'Not asked: the model stopped answering.');
                    continue;
                }

                if ($asked >= $limit) {
                    $open++;
                    $proposals[] = $this->record($finding, 'Not asked: the --limit was reached.');
                    continue;
                }

                $asked++;
                try {
                    $proposal = $this->propose($root, $finding, $rule, $model);
                    $unanswered = 0;
                } catch (ModelException $exception) {
                    $unanswered++;
                    $proposal = $this->record($finding, 'The model did not answer: ' . $exception->getMessage());
                }

                $proposals[] = $proposal;
                if ($proposal->getStatus() === self::PROPOSED) {
                    $accepted[] = $proposal;
                    continue;
                }

                $open++;
            }

            // A file is never left half changed: with a place still open, its patch is kept apart.
            $folder = $open === 0 ? $patchDir : $patchDir . self::HELD;
            $this->writeFile($root, (string) $file, $accepted, $rule, $folder);
        }

        return $proposals;
    }

    private function record(Finding $finding, string $note): PatchProposal
    {
        $record = new PatchProposal();
        $record->setFile($finding->getFile());
        $record->setStartLine($finding->getStartLine());
        $record->setEndLine($finding->getEndLine());
        $record->setStatus(self::FOR_A_PERSON);
        $record->setNote($note);

        return $record;
    }

    /**
     * Marked lines of each file, neighbouring lines joined into one range.
     *
     * @return array<string, Finding[]>
     */
    private function places(Assessment $assessment): array
    {
        $lines = [];
        foreach ($assessment->getFindings() as $finding) {
            if (!in_array($finding->getRuleId(), self::RULES, true)) {
                continue;
            }

            foreach ($finding->getLocations() as $location) {
                [$file, $line] = explode(':', $location);
                $lines[$file][] = (int) $line;
            }
        }

        $places = [];
        foreach ($lines as $file => $numbers) {
            $places[$file] = $this->ranges($file, $numbers);
        }

        return $places;
    }

    /**
     * @param int[] $numbers
     * @return Finding[]
     */
    private function ranges(string $file, array $numbers): array
    {
        sort($numbers);
        $ranges = [];
        $last = null;
        foreach (array_unique($numbers) as $number) {
            if ($last !== null) {
                if ($number <= $last->getEndLine() + 1) {
                    $last->setEndLine($number);
                    continue;
                }
            }

            $last = new Finding();
            $last->setFile($file);
            $last->setStartLine($number);
            $last->setEndLine($number);
            $ranges[] = $last;
        }

        return $ranges;
    }

    private function propose(string $root, Finding $finding, Rule $rule, string $model): PatchProposal
    {
        $record = $this->record($finding, '');
        $record->setModel($model);

        try {
            $path = $this->pathGuard->resolve($root, $finding->getFile(), $rule);
            $source = (string) file_get_contents($path);
            $view = $this->encoding->read($source);
            $prompt = $this->promptBuilder->buildUserPrompt($rule, $finding, $view);
            if (strlen($prompt) > self::MAX_PROMPT_CHARACTERS) {
                // A large file: the model gets the one function it has to change.
                $function = $this->injector->functionAround($view, $finding->getStartLine());
                $prompt = $this->promptBuilder->buildUserPrompt($rule, $finding, $view, $function);
            }

            if (strlen($prompt) > self::MAX_PROMPT_CHARACTERS) {
                $record->setNote('File too large for the model.');

                return $record;
            }

            $system = $this->promptBuilder->getSystemPrompt();
            $record->setPromptHash(hash('sha256', $system . $prompt));
            $schema = $this->proposalMapper->getSchema();
            $correction = '';
            for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
                $reply = $this->modelClient->complete($model, $system, $prompt . $correction, $schema);
                $proposal = $this->proposalMapper->map($reply->getContent());
                if ($proposal->getStatus() === ProposalMapper::STATUS_CANNOT_DO) {
                    $record->setNote('The model declined: ' . $proposal->getReason());

                    return $record;
                }

                $written = $proposal->getNewCode();
                $proposal->setNewCode($this->encoding->write($written, $source));
                $problems = $this->patchGate->check($rule, $finding, $source, $proposal);
                $problem = $this->safety->changeProblem($source, $finding, $proposal->getNewCode());
                if ($problem !== '') {
                    $problems[] = $problem;
                }

                $patched = $this->lineRange->replace($source, $finding, $proposal->getNewCode());
                if ($this->injector->namedInString($patched)) {
                    $problems[] = 'The call sits inside a quoted string. Close the quote and concatenate it.';
                }

                if (!$this->safety->onlyColumnChanged($source, $patched)) {
                    $problems[] = 'Only the column name may change. Concatenate the call and keep everything else.';
                }

                if ($problems === []) {
                    break;
                }

                $correction = "\n\nYour last answer was rejected: " . implode(' ', $problems)
                    . "\nIt was:\n" . $written . "\nAnswer again with that fixed.";
            }
        } catch (BoundaryException | PatchException $exception) {
            $record->setNote($exception->getMessage());

            return $record;
        }

        if ($problems !== []) {
            $record->setNote('Rejected by the checks: ' . implode(' ', $problems));

            return $record;
        }

        $record->setStatus(self::PROPOSED);
        $record->setNote(($attempt > 1 ? 'Second answer. ' : '') . $proposal->getReason());
        $record->setNewCode($proposal->getNewCode());

        return $record;
    }

    /**
     * One patch per file, checked again with all its changes together.
     *
     * @param PatchProposal[] $accepted
     */
    private function writeFile(string $root, string $file, array $accepted, Rule $rule, string $patchDir): void
    {
        if ($accepted === []) {
            return;
        }

        $source = (string) file_get_contents($root . '/' . $file);
        try {
            $changed = $this->changed($source, $accepted, $this->safety->constructorMustStay($root, $file));
            if ($this->safety->stillReadsColumn($changed)) {
                $why = 'The file still reads row_id from a result, so the query and its readers change together.';
                $this->returnToPerson($accepted, $why);

                return;
            }

            $context = new PatchContext();
            $context->setOriginalCode($source);
            $context->setNewCode($changed);
            $context->setPatchedFile($changed);
            if ($this->syntaxValidator->validate($rule, $context) !== []) {
                $this->returnToPerson($accepted, 'The changes to this file do not parse together.');

                return;
            }

            $this->diffWriter->execute($file, $source, $changed, $patchDir);
        } catch (PatchException $exception) {
            $this->returnToPerson($accepted, $exception->getMessage());
        }
    }

    /**
     * @param PatchProposal[] $accepted In line order.
     */
    private function changed(string $source, array $accepted, bool $lazy): string
    {
        $changed = $source;
        foreach (array_reverse($accepted) as $proposal) {
            $finding = new Finding();
            $finding->setStartLine($proposal->getStartLine());
            $finding->setEndLine($proposal->getEndLine());
            $changed = $this->lineRange->replace($changed, $finding, $proposal->getNewCode());
        }

        return $this->injector->execute($changed, $lazy);
    }

    /**
     * @param PatchProposal[] $accepted
     */
    private function returnToPerson(array $accepted, string $note): void
    {
        foreach ($accepted as $proposal) {
            $proposal->setStatus(self::FOR_A_PERSON);
            $proposal->setNote($note);
        }
    }
}
