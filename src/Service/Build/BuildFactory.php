<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Command\BuildCommand;
use CommerceMigration\Mapper\Build\ReplacementsMapper;
use CommerceMigration\Mapper\ProposalMapper;
use CommerceMigration\Mapper\RuleMapper;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Ai\PromptBuilder;
use CommerceMigration\Service\Ai\SecretRedactor;
use CommerceMigration\Service\Patch\LineRange;
use CommerceMigration\Service\Patch\PathGuard;
use CommerceMigration\Service\Rule\RuleLoader;
use CommerceMigration\Validator\AddedCallValidator;
use CommerceMigration\Validator\ForbiddenCodeValidator;
use CommerceMigration\Validator\MethodIntactValidator;
use CommerceMigration\Validator\SizeValidator;
use CommerceMigration\Validator\SyntaxValidator;
use CommerceMigration\Service\Apply\ProcessRunner;
use CommerceMigration\Service\Assess\ProjectFiles;
use CommerceMigration\Service\OutputGuard;
use CommerceMigration\Service\Safety\EnvironmentAddresses;
use CommerceMigration\Service\Safety\NetworkBlock;
use Symfony\Component\Yaml\Yaml;

/**
 * Wires the build command.
 */
class BuildFactory
{
    /**
     * @param string $toolDir
     * @param ModelClientInterface $model
     * @return BuildCommand
     */
    public function createCommand(string $toolDir, ModelClientInterface $model): BuildCommand
    {
        $runner = new ProcessRunner();
        $files = new ProjectFiles();
        $mapper = new ReplacementsMapper();
        $replacements = $mapper->fromConfig((array) Yaml::parseFile($toolDir . '/config/replacements.yaml'));
        $commits = new ProjectCommits($runner);
        $service = new BuildProjectService(
            new ProjectCheck(new OutputGuard()),
            new ModuleCopier(),
            new ModuleNames(),
            new NeedFinder($files),
            new MissingClassFinder($files, $runner, $toolDir . '/resources/find-classes.php'),
            $commits,
            new ClassRenamer($files, $replacements, $toolDir . '/magento'),
            $this->createSteps($toolDir, $model),
            new ModuleSwitch(new ModuleNames()),
            new NetworkBlock(new EnvironmentAddresses()),
            $replacements,
            $toolDir . '/magento',
            PHP_BINARY
        );

        return new BuildCommand($service, new BuildReportWriter(), $toolDir);
    }

    /**
     * The part that fixes errors, which the evals run on its own.
     *
     * @param string $toolDir
     * @param ModelClientInterface $model
     * @return MagentoStepService
     */
    public function createSteps(string $toolDir, ModelClientInterface $model): MagentoStepService
    {
        $runner = new ProcessRunner();
        $lines = new LineRange();
        $fixer = new CompileFixer(
            $model,
            new PromptBuilder(new SecretRedactor(), $lines),
            new ProposalMapper(),
            new PathGuard(),
            $lines,
            new MethodRange(),
            (new RuleLoader(new RuleMapper()))->load($toolDir . '/rules/code/compile_fix.yaml'),
            [
                new SizeValidator(),
                new ForbiddenCodeValidator(),
                new AddedCallValidator(),
                new MethodIntactValidator(),
                new SyntaxValidator(),
            ]
        );

        $commits = new ProjectCommits($runner);

        return new MagentoStepService(
            $runner,
            new ErrorParser(),
            $fixer,
            new KnownFix(new MethodRange()),
            new ModuleSwitch(new ModuleNames()),
            new MethodRange(),
            $commits
        );
    }
}
