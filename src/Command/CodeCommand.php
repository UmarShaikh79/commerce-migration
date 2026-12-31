<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Exception\AssessException;
use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Exception\ModelException;
use CommerceMigration\Service\Assess\AssessProjectService;
use CommerceMigration\Service\Code\CodeReportWriter;
use CommerceMigration\Service\Code\ComposerProposalService;
use CommerceMigration\Service\Code\FailureMemory;
use CommerceMigration\Service\Code\MemoryLocator;
use CommerceMigration\Service\Code\PatchProposalService;
use CommerceMigration\Service\Code\SchemaReferenceService;
use CommerceMigration\Service\Code\ThemeOverrideService;
use CommerceMigration\Service\Code\UnusedReferenceService;
use CommerceMigration\Service\OutputGuard;
use CommerceMigration\Service\Rule\RuleLoader;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate code <project>
 */
class CodeCommand extends Command
{
    /** @var \CommerceMigration\Service\Assess\AssessProjectService */
    private AssessProjectService $assessProject;

    /** @var \CommerceMigration\Service\Code\ComposerProposalService */
    private ComposerProposalService $composerProposal;

    /** @var \CommerceMigration\Service\Code\PatchProposalService */
    private PatchProposalService $patchProposal;

    /** @var \CommerceMigration\Service\Code\CodeReportWriter */
    private CodeReportWriter $reportWriter;

    /** @var \CommerceMigration\Service\OutputGuard */
    private OutputGuard $outputGuard;

    /** @var \CommerceMigration\Service\Rule\RuleLoader */
    private RuleLoader $ruleLoader;

    /** @var string */
    private string $toolDir;
    private UnusedReferenceService $unusedReferences;

    private SchemaReferenceService $schemaReferences;

    private ThemeOverrideService $themeOverrides;

    public function __construct(
        AssessProjectService $assessProject,
        ComposerProposalService $composerProposal,
        PatchProposalService $patchProposal,
        CodeReportWriter $reportWriter,
        OutputGuard $outputGuard,
        RuleLoader $ruleLoader,
        string $toolDir,
        UnusedReferenceService $unusedReferences,
        SchemaReferenceService $schemaReferences,
        ThemeOverrideService $themeOverrides
    ) {
        parent::__construct('code');
        $this->assessProject = $assessProject;
        $this->composerProposal = $composerProposal;
        $this->patchProposal = $patchProposal;
        $this->reportWriter = $reportWriter;
        $this->outputGuard = $outputGuard;
        $this->ruleLoader = $ruleLoader;
        $this->toolDir = $toolDir;
        $this->unusedReferences = $unusedReferences;
        $this->schemaReferences = $schemaReferences;
        $this->themeOverrides = $themeOverrides;
    }

    protected function configure(): void
    {
        $this->setDescription('Propose a Community composer.json and code changes. Changes nothing in the project.');
        $this->addArgument('project', InputArgument::REQUIRED, 'A copy of the Commerce project.');
        $this->addOption('patches', null, InputOption::VALUE_NONE, 'Ask the local model to replace row_id with the link field.');
        $this->addOption('model', null, InputOption::VALUE_REQUIRED, 'Ollama model on this machine.', 'gpt-oss:20b');
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Most places sent to the model.', '10');
        $this->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Run folder, outside the project.');
        $memory = 'File holding what earlier runs on this project learned. Default: under work/memory.';
        $this->addOption('memory', null, InputOption::VALUE_REQUIRED, $memory);
        $this->addOption('no-memory', null, InputOption::VALUE_NONE, 'Neither read nor write that file.');
        $installed = 'An installed Open Source project, to check replaced packages against.';
        $this->addOption('target', null, InputOption::VALUE_REQUIRED, $installed);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $project = (string) $input->getArgument('project');
        $target = (string) $input->getOption('output');
        if ($target === '') {
            $target = $this->toolDir . '/work/code-' . date('Ymd-His');
        }

        try {
            $assessment = $this->assessProject->execute($project);
            $this->outputGuard->prepare($project, $target);
            $root = (string) realpath($project);
            $packages = $this->targetPackages((string) $input->getOption('target'));
            $composer = $this->composerProposal->execute($root, $assessment, $packages);
            $patches = null;
            if ($input->getOption('patches')) {
                $rule = $this->ruleLoader->load($this->toolDir . '/rules/code/link_field.yaml');
                $model = (string) $input->getOption('model');
                $limit = (int) $input->getOption('limit');
                $patchDir = $target . '/patches';
                $patches = $this->patchProposal->execute($root, $assessment, $rule, $model, $limit, $patchDir, $this->memory($input, $root));
            }

            $unused = [];
            $schema = [];
            $themes = [];
            if ($input->getOption('patches')) {
                $unused = $this->unusedReferences->execute($root, $assessment, $target . '/patches');
                $schema = $this->schemaReferences->execute($root, $assessment, $target . '/patches');
                $themeRule = $this->ruleLoader->load($this->toolDir . '/rules/code/theme_template.yaml');
                $themes = $this->themeOverrides->execute($root, $assessment, $themeRule, $model, $target);
            }

            $report = $this->reportWriter->execute($composer, $patches, $target, $unused, $schema, $themes);
        } catch (AssessException | BoundaryException | ModelException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $output->writeln('Report: ' . $report);

        return Command::SUCCESS;
    }

    private function memory(InputInterface $input, string $root): FailureMemory
    {
        if ($input->getOption('no-memory')) {
            return new FailureMemory();
        }

        $locator = new MemoryLocator($this->toolDir, $this->outputGuard);

        return new FailureMemory($locator->locate($root, (string) $input->getOption('memory')));
    }

    /**
     * @return string[]|null Null when no new store was named.
     * @throws AssessException
     */
    private function targetPackages(string $target): ?array
    {
        if ($target === '') {
            return null;
        }

        $lock = (string) @file_get_contents($target . '/composer.lock');
        $packages = json_decode($lock, true)['packages'] ?? null;
        if (!is_array($packages)) {
            throw new AssessException('--target needs a readable composer.lock.');
        }

        return array_column($packages, 'name');
    }
}
