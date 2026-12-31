<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Data\Safety\SafetyContext;
use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\ResourceModel\Safety\SafetyResource;

/**
 * Makes a copy safe to test, and refuses to treat a tested copy as the live one.
 */
class SafetyService
{
    /** @var \CommerceMigration\Service\Safety\ProjectConfiguration */
    private ProjectConfiguration $configuration;

    /** @var \CommerceMigration\Service\Safety\SafetyRuleInterface[] */
    private array $rules;

    private SecretReader $secretReader;

    private TableSecretRule $tableSecrets;

    private OutsideCallScanner $callScanner;

    /**
     * @param ProjectConfiguration $configuration
     * @param SecretReader $secretReader
     * @param SafetyRuleInterface[] $rules
     */
    public function __construct(
        ProjectConfiguration $configuration,
        SecretReader $secretReader,
        array $rules,
        TableSecretRule $tableSecrets,
        OutsideCallScanner $callScanner
    ) {
        $this->configuration = $configuration;
        $this->secretReader = $secretReader;
        $this->rules = $rules;
        $this->tableSecrets = $tableSecrets;
        $this->callScanner = $callScanner;
    }

    /**
     * @param SafetyResource $resource
     * @param string $projectDir
     * @param string $baseUrl
     * @param string $runDir
     * @param callable $say
     * @return void
     * @throws UpgradeException
     */
    public function secure(
        SafetyResource $resource,
        string $projectDir,
        string $baseUrl,
        string $runDir,
        callable $say
    ): void {
        if (preg_match('#^https?://[^/\s]+(/[^\s]*)?$#', $baseUrl) !== 1) {
            throw new UpgradeException('--base-url needs a full address, such as http://localhost/.');
        }

        $outside = $this->configuration->outsideAddresses($projectDir);
        if ($outside !== []) {
            throw new UpgradeException('env.php of the test copy points at other servers, so nothing was started: '
                . implode('; ', $outside));
        }

        $entries = array_merge($resource->entries(), $this->configuration->lockedEntries($projectDir));
        $unread = $this->readSecrets($entries, $projectDir, $say);
        $context = $this->context($entries, $projectDir, rtrim($baseUrl, '/') . '/');
        $changes = [];
        foreach ($this->rules as $rule) {
            array_push($changes, ...$rule->changes($entries, $context));
        }

        $integrations = $resource->integrationEndpoints();
        $this->record($changes, $integrations, $runDir);

        $locked = [];
        foreach ($changes as $change) {
            if ($change->getEntry()->getLocked()) {
                $locked[] = $change;
                continue;
            }

            $resource->save($change->getEntry(), (string) $change->getValue());
        }

        $resource->clearIntegrationEndpoints();
        $cleaned = $this->cleanContent($resource, $runDir);
        if ($cleaned > 0) {
            $say($cleaned . ' pages and blocks had outside scripts removed. Their old content is in the run folder.');
        }

        $emptied = $this->emptyTableSecrets($resource, $runDir);
        if ($emptied > 0) {
            $say($emptied . ' logins and servers in module tables were emptied. See safety-tables.jsonl.');
        }

        $resource->markSecured(date('c'));
        $this->configuration->secure($projectDir, $locked, $runDir);
        $say(sprintf(
            'Test copy made safe: %d settings changed, %d integration addresses cleared, cron and consumers off.',
            count($changes),
            count($integrations)
        ));
        $left = [];
        foreach ($this->rules as $rule) {
            array_push($left, ...$rule->leftAlone($entries));
        }

        if ($left !== []) {
            file_put_contents($runDir . '/safety-look-at.txt', implode("\n", $left) . "\n");
            $say(count($left) . ' text settings hold outside links and stay as they are. See safety-look-at.txt.');
        }

        $this->listOutsideCalls($projectDir, $runDir, $say);

        if ($unread > 0) {
            $say($unread . ' encrypted settings do not open with the project\'s key, so Magento cannot read them either.');
        }
    }

    /**
     * Adds the readable form to each encrypted entry.
     *
     * @return int How many stay unread.
     */
    private function readSecrets(array $entries, string $projectDir, callable $say): int
    {
        $keys = $this->configuration->cryptKeys($projectDir);
        $read = 0;
        $unread = 0;
        foreach ($entries as $entry) {
            $value = (string) $entry->getValue();
            if (!$this->secretReader->isEncrypted($value)) {
                continue;
            }

            $plain = $this->secretReader->read($value, $keys);
            $entry->setPlain($plain);
            $plain === null ? $unread++ : $read++;
        }

        if ($read > 0) {
            $say($read . ' encrypted settings read with the project\'s key.');
        }

        return $unread;
    }

    /**
     * settings.crypt.keep: going live with a key that opens nothing would lose every stored secret.
     *
     * @param SafetyResource $resource
     * @param string $projectDir
     * @param callable $say
     * @return void
     * @throws UpgradeException
     */
    public function assertKeyOpensSecrets(SafetyResource $resource, string $projectDir, callable $say): void
    {
        $keys = $this->configuration->cryptKeys($projectDir);
        if ($keys === []) {
            throw new UpgradeException('env.php has no encryption key. Copy the whole key list of the live store.');
        }

        $encrypted = 0;
        $unread = [];
        foreach (array_merge($resource->entries(), $this->configuration->lockedEntries($projectDir)) as $entry) {
            $value = (string) $entry->getValue();
            if (!$this->secretReader->isEncrypted($value)) {
                continue;
            }

            $encrypted++;
            if ($this->secretReader->read($value, $keys) === null) {
                $unread[] = (string) $entry->getPath();
            }
        }

        if ($encrypted > 0 && count($unread) === $encrypted) {
            throw new UpgradeException('The encryption key opens none of the ' . $encrypted
                . ' stored secrets. Copy the key list of the live store.');
        }

        foreach (array_unique($unread) as $path) {
            $say('The key does not open the setting ' . $path);
        }
    }

    /**
     * The old value and the row it came from are kept before anything is emptied.
     */
    private function emptyTableSecrets(SafetyResource $resource, string $runDir): int
    {
        $count = 0;
        foreach ($this->tableSecrets->places($resource->textColumns()) as $place) {
            $encrypted = $place['kind'] === TableSecretRule::SECRET;
            foreach ($resource->filled($place['table'], $place['column']) as $row) {
                if ($encrypted && !$this->secretReader->isEncrypted($row['value'])) {
                    continue;
                }

                $file = $runDir . '/safety-tables.jsonl';
                touch($file);
                chmod($file, 0600);
                file_put_contents($file, json_encode($place + $row, JSON_THROW_ON_ERROR) . "\n", FILE_APPEND);
                $resource->emptyValue($place['table'], $place['column'], $row['key'], $row['value']);
                $count++;
            }
        }

        return $count;
    }

    private function listOutsideCalls(string $projectDir, string $runDir, callable $say): void
    {
        $calls = $this->callScanner->scan($projectDir);
        if ($calls === []) {
            return;
        }

        file_put_contents($runDir . '/safety-outside-calls.txt', implode("\n", $calls) . "\n");
        $say(count($calls) . ' modules send mail or connect to servers in their own code, which these settings '
            . 'cannot stop. See safety-outside-calls.txt.');
    }

    /**
     * @throws UpgradeException When the database or the project still carries test settings.
     */
    public function assertNeverSecured(SafetyResource $resource, string $projectDir): void
    {
        if ($resource->isSecured()) {
            throw new UpgradeException('This database holds test settings. Start the cutover from a new copy.');
        }

        if ($this->configuration->isSecured($projectDir)) {
            throw new UpgradeException('The project\'s env.php holds test settings. Restore the live one first.');
        }
    }

    private function cleanContent(SafetyResource $resource, string $runDir): int
    {
        $count = 0;
        foreach ($this->rules as $rule) {
            if (!$rule instanceof ScriptRule) {
                continue;
            }

            foreach ($resource->scriptedContent() as $place) {
                $safe = $rule->clean($place['content']);
                if ($safe === $place['content']) {
                    continue;
                }

                // Kept before the change, so nothing is lost.
                $file = $runDir . '/safety-content.jsonl';
                touch($file);
                chmod($file, 0600);
                file_put_contents($file, json_encode($place, JSON_THROW_ON_ERROR) . "\n", FILE_APPEND);
                $resource->saveContent($place, $safe);
                $count++;
            }
        }

        return $count;
    }

    private function context(array $entries, string $projectDir, string $baseUrl): SafetyContext
    {
        $codes = $this->configuration->paymentCodes($projectDir);
        foreach ($entries as $entry) {
            if (preg_match('#^payment/([^/]+)/active$#', (string) $entry->getPath(), $match) === 1) {
                $codes[] = $match[1];
            }
        }

        $context = new SafetyContext();
        $context->setBaseUrl($baseUrl)->setPaymentCodes(array_values(array_unique($codes)));

        return $context;
    }

    /**
     * Keeps what every value was. Values can hold secrets, so the file is for the owner only.
     */
    private function record(array $changes, array $integrations, string $runDir): void
    {
        if (!is_dir($runDir)) {
            mkdir($runDir, 0700, true);
        }

        $lines = [];
        foreach ($changes as $change) {
            $entry = $change->getEntry();
            $lines[] = json_encode([
                'scope' => $entry->getScope(),
                'scope_key' => $entry->getScopeKey(),
                'path' => $entry->getPath(),
                'locked' => $entry->getLocked(),
                'was' => $entry->getValue(),
                'now' => $change->getValue(),
            ], JSON_THROW_ON_ERROR);
        }

        foreach ($integrations as $line) {
            $lines[] = json_encode(['integration' => explode("\t", $line)], JSON_THROW_ON_ERROR);
        }

        $file = $runDir . '/safety-changes.jsonl';
        touch($file);
        chmod($file, 0600);
        file_put_contents($file, implode("\n", $lines) . "\n", FILE_APPEND);
    }
}
