<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Mapper\Handover\HandoverMapper;
use CommerceMigration\Service\Handover\HandoverStore;
use CommerceMigration\Service\Handover\ResultQuestions;
use CommerceMigration\Exception\AssessException;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\Mapper\Component\ComponentMapper;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\ResourceModel\Store\StoreDatabase;
use CommerceMigration\Service\Component\ComponentCheck;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Verify\VerifiedStage;
use CommerceMigration\Validator\AcceptanceValidator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * bin/migrate components
 */
class ComponentsCommand extends Command
{
    private ReaderFactory $readerFactory;

    private DatabaseConfigLoader $configLoader;

    private ComponentMapper $mapper;

    private AcceptanceValidator $validator;

    private ComponentCheck $check;

    private VerifiedStage $verifiedStage;

    private StageStore $stageStore;

    private string $toolDir;

    public function __construct(
        ReaderFactory $readerFactory,
        DatabaseConfigLoader $configLoader,
        ComponentMapper $mapper,
        AcceptanceValidator $validator,
        ComponentCheck $check,
        VerifiedStage $verifiedStage,
        StageStore $stageStore,
        string $toolDir
    ) {
        parent::__construct('components');
        $this->readerFactory = $readerFactory;
        $this->configLoader = $configLoader;
        $this->mapper = $mapper;
        $this->validator = $validator;
        $this->check = $check;
        $this->verifiedStage = $verifiedStage;
        $this->stageStore = $stageStore;
        $this->toolDir = $toolDir;
    }

    protected function configure(): void
    {
        $this->setDescription('List the Commerce features that hold data, and stop on those not rebuilt.');
        $required = InputOption::VALUE_REQUIRED;
        $this->addOption('from', null, $required, 'Database configuration file of the converted copy.');
        $this->addOption('accept', null, $required, 'File naming blockers the owner accepts, with by and reason.', '');
        $this->addOption('status', null, $required, 'Stage record of this migration.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $config = $this->configLoader->load((string) $input->getOption('from'));
            $identity = $this->readerFactory->createVerifier($config)->identity();
            $workDir = $this->toolDir . '/work/' . $config->getDatabase();
            $status = (string) ($input->getOption('status') ?: $workDir . '/status.yaml');
            $this->stageStore->assertMayStart($status, 'components', $identity);

            $list = Yaml::parseFile($this->toolDir . '/docs/components.yaml')['components'];
            $components = $this->mapper->map($list);
            $accepted = $this->accepted((string) $input->getOption('accept'));
            $ids = array_map(static fn ($component): string => $component->getId(), $components);
            $this->validator->validate($accepted, $ids);

            $database = new StoreDatabase($this->readerFactory->createWriter($config));
            $work = function () use ($components, $database, $accepted, $output, $status): array {
                $results = $this->check->execute($components, $database, $accepted);
                (new HandoverStore(new HandoverMapper()))->replaceStep(
                    $status,
                    'components',
                    (new ResultQuestions())->execute('components', $results, 'the acceptance file (--accept)')
                );
                foreach ($results as $result) {
                    $state = $result->getFailures() === [] ? 'ok     ' : 'BLOCKER';
                    $output->writeln(sprintf('%s %-28s %s', $state, $result->getName(), $result->getSummary()));
                }

                return $results;
            };
            $outputDir = $workDir . '/components/' . date('Ymd-His');
            $passed = $this->verifiedStage->execute('components', $identity, $status, $outputDir, $work);
        } catch (AssessException | VerifyException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        return $passed ? Command::SUCCESS : Command::FAILURE;
    }

    private function accepted(string $file): array
    {
        if ($file === '') {
            return [];
        }

        if (!is_file($file)) {
            throw new VerifyException('Acceptance file not found: ' . $file);
        }

        return (array) (Yaml::parseFile($file)['accepted'] ?? []);
    }
}
