<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Command\CodeCommand;
use CommerceMigration\Mapper\ProposalMapper;
use CommerceMigration\Mapper\RuleMapper;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Ai\PromptBuilder;
use CommerceMigration\Service\Ai\SecretRedactor;
use CommerceMigration\Service\Assess\AssessFactory;
use CommerceMigration\Service\Assess\ProjectFiles;
use CommerceMigration\Service\OutputGuard;
use CommerceMigration\Service\Patch\LineRange;
use CommerceMigration\Service\Patch\PatchGate;
use CommerceMigration\Service\Patch\PathGuard;
use CommerceMigration\Service\Rule\RuleLoader;
use CommerceMigration\Validator\AddedCallValidator;
use CommerceMigration\Validator\ForbiddenCodeValidator;
use CommerceMigration\Validator\ResidueValidator;
use CommerceMigration\Validator\SizeValidator;
use CommerceMigration\Validator\SyntaxValidator;
use CommerceMigration\Validator\TemplateValidator;

/**
 * Wires the code command.
 */
class CodeFactory
{
    /**
     * @param string $toolDir
     * @param ModelClientInterface $modelClient
     * @return CodeCommand
     */
    public function createCommand(string $toolDir, ModelClientInterface $modelClient): CodeCommand
    {
        $assessFactory = new AssessFactory();
        $assessProject = $assessFactory->createService($toolDir);
        $files = new ProjectFiles();
        $composerProposal = new ComposerProposalService($files, $toolDir . '/config/target/composer-2.4.9.json');
        $lineRange = new LineRange();
        $syntaxValidator = new SyntaxValidator();
        $sizeValidator = new SizeValidator();
        $forbiddenCodeValidator = new ForbiddenCodeValidator();
        $residueValidator = new ResidueValidator();
        $addedCallValidator = new AddedCallValidator();
        $validators = [
            $sizeValidator,
            $forbiddenCodeValidator,
            $residueValidator,
            $addedCallValidator,
            $syntaxValidator,
        ];
        $pathGuard = new PathGuard();
        $secretRedactor = new SecretRedactor();
        $promptBuilder = new PromptBuilder($secretRedactor, $lineRange);
        $proposalMapper = new ProposalMapper();
        $patchGate = new PatchGate($validators, $lineRange);
        $diffWriter = new DiffWriter();
        $injector = new LinkFieldInjector();
        $classUsage = new ClassUsage();
        $safety = new LinkFieldSafety($injector, $classUsage, $files);
        $patchProposal = new PatchProposalService(
            $pathGuard,
            $promptBuilder,
            $modelClient,
            $proposalMapper,
            $patchGate,
            $lineRange,
            $syntaxValidator,
            $diffWriter,
            $injector,
            $safety,
            new SourceEncoding()
        );
        $reportWriter = new CodeReportWriter();
        $outputGuard = new OutputGuard();
        $ruleMapper = new RuleMapper();
        $ruleLoader = new RuleLoader($ruleMapper);
        $command = new CodeCommand(
            $assessProject,
            $composerProposal,
            $patchProposal,
            $reportWriter,
            $outputGuard,
            $ruleLoader,
            $toolDir,
            new UnusedReferenceService($files, $diffWriter),
            new SchemaReferenceService($files, $diffWriter),
            new ThemeOverrideService($files, $modelClient, new TemplateValidator(), $secretRedactor, $toolDir)
        );

        return $command;
    }
}
