<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\Data\Rule;
use CommerceMigration\Exception\ModelException;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Ai\SecretRedactor;
use CommerceMigration\Service\Assess\ProjectFiles;
use CommerceMigration\Validator\TemplateValidator;
use Symfony\Component\Yaml\Yaml;

/**
 * For each theme override of a Commerce template: says whether the theme changed anything, and where it did,
 * asks the local model to carry the change into our template. Proposals are files in the run folder to review.
 */
class ThemeOverrideService
{
    private const RULE = 'custom.theme.override';
    private const PATH = '#^app/design/([a-z]+)/([^/]+/[^/]+)/Magento_([A-Za-z0-9]+)/templates/(.+\.phtml)$#';
    private const MAX_PROMPT_CHARACTERS = 20000;
    private const MAX_ATTEMPTS = 2;

    private ProjectFiles $files;

    private ModelClientInterface $modelClient;

    private TemplateValidator $validator;

    private SecretRedactor $redactor;

    private string $toolDir;

    public function __construct(
        ProjectFiles $files,
        ModelClientInterface $modelClient,
        TemplateValidator $validator,
        SecretRedactor $redactor,
        string $toolDir
    ) {
        $this->files = $files;
        $this->modelClient = $modelClient;
        $this->validator = $validator;
        $this->redactor = $redactor;
        $this->toolDir = $toolDir;
    }

    /**
     * @param string $root
     * @param Assessment $assessment
     * @param Rule $rule
     * @param string $model
     * @param string $outputDir
     * @return string[] One line per override: what happened to it.
     */
    public function execute(string $root, Assessment $assessment, Rule $rule, string $model, string $outputDir): array
    {
        $map = (array) Yaml::parseFile($this->toolDir . '/config/templates.yaml');
        $done = [];
        foreach ($this->overrides($assessment) as $file) {
            if (preg_match(self::PATH, $file, $part) !== 1) {
                $done[] = 'by hand ' . $file . ': not a template';
                continue;
            }

            [, $area, $theme, $module, $template] = $part;
            $theirs = $this->files->read($root, $file);
            if ($this->isCopy($root, $area, $module, $template, $theirs)) {
                $done[] = 'drop ' . $file . ': the same as the Commerce template';
                continue;
            }

            $target = $map[$module]['templates'][$template] ?? null;
            if ($target === null) {
                $done[] = 'by hand ' . $file . ': no template of ours is listed for it';
                continue;
            }

            $ours = 'CommerceMigration_' . $map[$module]['module'] . '/templates/' . $target;
            $source = $this->toolDir . '/magento/CommerceMigration/' . $map[$module]['module']
                . '/view/' . $area . '/templates/' . $target;
            $proposal = 'theme-proposals/app/design/' . $area . '/' . $theme . '/' . $ours;
            $problem = $this->propose($rule, $model, $module, $theirs, $source, $outputDir . '/' . $proposal);
            $done[] = $problem === ''
                ? 'proposed ' . $proposal . ' from ' . $file
                : 'by hand ' . $file . ' (ours is ' . $ours . '): ' . $problem;
        }

        return $done;
    }

    /**
     * @return string[]
     */
    private function overrides(Assessment $assessment): array
    {
        $files = [];
        foreach ($assessment->getFindings() as $finding) {
            if ($finding->getRuleId() === self::RULE) {
                $files = array_merge($files, (array) $finding->getLocations());
            }
        }

        return array_values(array_unique($files));
    }

    private function isCopy(string $root, string $area, string $module, string $template, string $theirs): bool
    {
        $folder = strtolower((string) preg_replace('#(?<!^)[A-Z]#', '-$0', $module));
        $original = $root . '/vendor/magento/module-' . $folder . '/view/' . $area . '/templates/' . $template;
        if (!is_file($original)) {
            return false;
        }

        return trim((string) file_get_contents($original)) === trim($theirs);
    }

    /**
     * @return string Empty when a proposal was written, else why not.
     */
    private function propose(
        Rule $rule,
        string $model,
        string $module,
        string $theirs,
        string $source,
        string $target
    ): string {
        if (!is_file($source)) {
            return 'our template is missing';
        }

        $ours = (string) file_get_contents($source);
        $user = "THEME FILE:\n" . $this->redactor->redact($theirs) . "\n\nCOMPONENT TEMPLATE:\n" . $ours;
        if (strlen($user) > self::MAX_PROMPT_CHARACTERS) {
            return 'too large for the model';
        }

        $schema = [
            'type' => 'object',
            'properties' => ['cannot_do' => ['type' => 'boolean'], 'template' => ['type' => 'string']],
            'required' => ['cannot_do', 'template'],
        ];
        $problem = '';
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $again = $problem === '' ? '' : "\n\nYour last answer was rejected: " . $problem;
            try {
                $reply = $this->modelClient->complete($model, (string) $rule->getInstruction(), $user . $again, $schema);
            } catch (ModelException $exception) {
                return 'the model did not answer: ' . $exception->getMessage();
            }

            $answer = json_decode((string) $reply->getContent(), true);
            if (!is_array($answer)) {
                $problem = 'not an answer in the asked form';
                continue;
            }

            if ($answer['cannot_do'] ?? false) {
                return 'the model could not do it';
            }

            $new = (string) ($answer['template'] ?? '');
            $problem = implode('; ', $this->validator->validate($ours, $new, $module));
            if ($problem === '') {
                $this->write($target, $new);

                return '';
            }
        }

        return $problem;
    }

    private function write(string $path, string $content): void
    {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }

        file_put_contents($path, rtrim($content) . "\n");
    }
}
