<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Data\Build\CompileError;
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
use CommerceMigration\Service\Patch\PathGuard;

/**
 * Asks the local model to change one method so that an error goes away. It sees the rule, the file and the error,
 * and can change only the lines of that method, in the store's own code.
 */
class CompileFixer
{
    private const OURS = 'app/code/CommerceMigration/';

    /**
     * @param \CommerceMigration\Validator\PatchValidatorInterface[] $validators
     */
    public function __construct(
        private readonly ModelClientInterface $model,
        private readonly PromptBuilder $prompts,
        private readonly ProposalMapper $proposals,
        private readonly PathGuard $paths,
        private readonly LineRange $lines,
        private readonly MethodRange $methods,
        private readonly Rule $rule,
        private readonly array $validators
    ) {
    }

    /**
     * @param string $project
     * @param CompileError $error
     * @param string $modelName
     * @param string $rejected Why the last try was not kept, or nothing.
     * @return array{0: string, 1: string} The new file content and the model's reason.
     * @throws BoundaryException
     * @throws ModelException
     * @throws PatchException
     */
    public function execute(string $project, CompileError $error, string $modelName, string $rejected): array
    {
        if ($error->getFile() === '') {
            throw new BoundaryException('The error names no file of the project.');
        }

        if (str_starts_with($error->getFile(), self::OURS)) {
            throw new BoundaryException('The error is in a replacement module of the tool.');
        }

        $path = $this->paths->resolve($project, $error->getFile(), $this->rule);
        $source = (string) file_get_contents($path);
        [$first, $last] = $this->methods->execute($source, $error->getLine());
        $finding = new Finding();
        $finding->setFile($error->getFile())->setStartLine($first)->setEndLine($last);
        if ($last - $first + 1 > $this->rule->getMaxChangedLines()) {
            throw new BoundaryException('The method is too long to hand to the model.');
        }

        $user = $this->prompts->buildUserPrompt($this->rule, $finding, $source)
            . "\nERROR on line " . $error->getLine() . ":\n" . $error->getMessage() . "\n";
        if ($rejected !== '') {
            $user .= "\nYour last answer was not kept: " . $rejected . "\n";
        }

        $system = $this->prompts->getSystemPrompt();
        $reply = $this->model->complete($modelName, $system, $user, $this->proposals->getSchema());
        $proposal = $this->proposals->map((string) $reply->getContent());
        if ($proposal->getStatus() !== ProposalMapper::STATUS_PATCH) {
            throw new BoundaryException('The model declined: ' . $proposal->getReason());
        }

        $context = new PatchContext();
        $context->setOriginalCode($this->lines->read($source, $finding));
        $context->setNewCode((string) $proposal->getNewCode());
        $context->setPatchedFile($this->lines->replace($source, $finding, (string) $proposal->getNewCode()));
        $this->check($context);

        return [$context->getPatchedFile(), (string) $proposal->getReason()];
    }

    private function check(PatchContext $context): void
    {
        $problems = [];
        foreach ($this->validators as $validator) {
            array_push($problems, ...$validator->validate($this->rule, $context));
        }

        if ($problems !== []) {
            throw new BoundaryException('Rejected by the checks: ' . implode(' ', $problems));
        }
    }
}
