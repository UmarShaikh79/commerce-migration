<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Shell;

use CommerceMigration\Exception\QuitException;
use CommerceMigration\Service\Guide\GuideStore;
use CommerceMigration\Service\Stage\StageStore;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Gets a migration ready: folder, database files, permission, projects and services. Each answer is saved.
 */
class SetupService
{
    public const DATABASES = ['source' => 'old', 'copy' => 'copy', 'new' => 'new'];
    private const PERMISSION = 'mysql permission';

    private SystemCheckInterface $system;

    private GuideStore $store;

    public function __construct(SystemCheckInterface $system, GuideStore $store)
    {
        $this->system = $system;
        $this->store = $store;
    }

    /**
     * @return string The working folder, ready to be written to.
     * @throws QuitException
     */
    public function folder(Conversation $talk, string $given): string
    {
        while (true) {
            $typed = $given === '' ? $talk->text('Where should I keep this migration? Give a folder.') : $given;
            $given = '';
            $folder = $this->full($typed);
            if (is_file($folder . '/guide.yaml')) {
                return $folder;
            }

            if ($this->isInsideProject($folder)) {
                $talk->say('That is inside a Magento project. Give a folder outside of it.');
                continue;
            }

            $ask = is_dir($folder)
                ? 'May I write files in this folder? (yes/no)'
                : 'That folder does not exist. May I create it and write files in it? (yes/no)';
            if ($talk->choose($ask, ['yes' => 'go ahead', 'no' => 'give another folder']) !== 'yes') {
                continue;
            }

            if (!is_dir($folder) && !@mkdir($folder, 0700, true)) {
                $talk->say('I could not create it. Give another folder.');
                continue;
            }

            $this->store->saveSettings($folder, ['created' => date('c')]);
            $talk->say('<info>+ This is now your working folder.</info>');

            return $folder;
        }
    }

    /**
     * Asks only for what is still missing.
     *
     * @return array The settings of the run.
     * @throws QuitException
     */
    public function execute(Conversation $talk, string $folder): array
    {
        $settings = $this->store->readSettings($folder);
        $settings = $this->databases($talk, $folder, $settings);
        $this->permission($talk, $folder, $settings);
        $settings = $this->projects($talk, $folder, $settings);
        $settings = $this->programs($talk, $folder, $settings);

        return $settings;
    }

    /**
     * Passwords named by password_env are asked once per window, hidden, and kept in memory only.
     */
    public function passwords(Conversation $talk, array $settings): void
    {
        foreach (self::DATABASES as $key => $name) {
            $variable = $this->passwordVariable((string) ($settings[$key] ?? ''));
            if ($variable === '' || getenv($variable) !== false) {
                continue;
            }

            putenv($variable . '=' . $talk->secret("Password of the database in $name.yaml (not shown, not saved):"));
        }
    }

    private function passwordVariable(string $file): string
    {
        if (!is_file($file)) {
            return '';
        }

        try {
            $variable = (string) (((array) Yaml::parseFile($file))['password_env'] ?? '');
        } catch (ParseException $exception) {
            return '';
        }

        return preg_match('/^[A-Z_][A-Z0-9_]*$/', $variable) === 1 ? $variable : '';
    }

    private function databases(Conversation $talk, string $folder, array $settings): array
    {
        if (isset($settings['source'], $settings['copy'], $settings['new'])) {
            $this->passwords($talk, $settings);

            return $settings;
        }

        $this->templates($folder);
        $talk->say('');
        $talk->say('I made three files for your databases, in ' . $folder . '/databases:');
        $talk->say('  old.yaml    the old store (only read)');
        $talk->say('  copy.yaml   a copy I will create and work on');
        $talk->say('  new.yaml    the upgraded store, which I will create');
        $files = [];
        foreach (self::DATABASES as $key => $name) {
            $files[$key] = "$folder/databases/$name.yaml";
        }

        while (true) {
            $talk->choose('Fill them in, then type "done".', ['done' => 'I filled them in']);
            $this->passwords($talk, $files);
            $wrong = 0;
            // A database a step has already made is meant to be there.
            $made = (new StageStore())->read("$folder/status.yaml");
            $there = ['source' => true, 'copy' => isset($made['copy']), 'new' => isset($made['upgrade'])];
            foreach (self::DATABASES as $key => $name) {
                $problem = $this->system->database($files[$key], $there[$key]);
                $talk->tell($problem === '' ? "  + $name.yaml is fine" : "  x $name.yaml: $problem");
                $wrong += $problem === '' ? 0 : 1;
                $this->forget($problem, $files[$key]);
            }

            if ($wrong === 0) {
                return $this->save($folder, $settings + $files);
            }
        }
    }

    /**
     * A password that did not work is asked again.
     */
    private function forget(string $problem, string $file): void
    {
        $variable = $this->passwordVariable($file);
        if ($variable !== '' && str_starts_with($problem, 'cannot connect')) {
            putenv($variable);
        }
    }

    private function templates(string $folder): void
    {
        if (!is_dir("$folder/databases")) {
            mkdir("$folder/databases", 0700, true);
        }

        foreach (self::DATABASES as $name) {
            $file = "$folder/databases/$name.yaml";
            if (is_file($file)) {
                continue;
            }

            $variable = 'MIGRATE_' . strtoupper($name) . '_PASSWORD';
            file_put_contents($file, "# Fill in the database name and the user. The password is asked for.\n"
                . "host: 127.0.0.1\nport: 3306\ndatabase: ''\nuser: ''\npassword_env: $variable\n");
        }
    }

    private function permission(Conversation $talk, string $folder, array $settings): void
    {
        if (($this->store->last($folder, self::PERMISSION)['result'] ?? '') === GuideStore::PASSED) {
            return;
        }

        $talk->say('');
        $talk->say('This is what I will do in MySQL:');
        $talk->say('  - old database: read it');
        $talk->say('  - copy database: create it, load the old data, convert it');
        $talk->say('  - new database: create it and upgrade it');
        $talk->say('  I never drop a database.');
        $answer = $talk->choose('Do I have your permission? (yes/no)', ['yes' => 'allow this', 'no' => 'stop here']);
        if ($answer !== 'yes') {
            throw new QuitException();
        }

        $this->store->add($folder, ['step' => self::PERMISSION, 'answer' => 'yes', 'result' => GuideStore::PASSED]);
    }

    private function projects(Conversation $talk, string $folder, array $settings): array
    {
        $needs = [
            'project' => ['Where is the code of the old store?', ['composer.json'], 'a folder with composer.json'],
            'target' => [
                'Where is the new Magento Open Source store (installed, using the database in new.yaml)?',
                ['composer.lock', 'app/etc/env.php'],
                'an installed Magento: composer.lock and app/etc/env.php',
            ],
        ];
        foreach ($needs as $key => [$question, $files, $wanted]) {
            while (!isset($settings[$key])) {
                $typed = $this->full($talk->text($question));
                $missing = array_filter($files, static fn (string $file): bool => !is_file("$typed/$file"));
                if ($missing !== []) {
                    $talk->tell("  x I need $wanted.");
                    continue;
                }

                if (str_starts_with($folder . '/', $typed . '/')) {
                    $talk->say('  x Your working folder is inside it. That is not allowed.');
                    continue;
                }

                $talk->say($key === 'project'
                    ? '  + Found. I only read the old store\'s code.'
                    : '  + Found. I change this folder only when you say yes to the upgrade.');
                $settings = $this->save($folder, [$key => $typed] + $settings);
            }
        }

        return $settings;
    }

    private function programs(Conversation $talk, string $folder, array $settings): array
    {
        while (!isset($settings['mysql_path'])) {
            $path = $this->system->mysqlPath();
            if ($path === '') {
                $path = $this->full($talk->text('I cannot find mysqldump. In which folder is it?'));
            }

            if (!is_executable("$path/mysqldump")) {
                $talk->say('  x There is no mysqldump there.');
                continue;
            }

            $settings = $this->save($folder, ['mysql_path' => $path] + $settings);
        }

        $talk->say($this->system->isListening(9200)
            ? '  + The search server answers.'
            : '  x No search server on port 9200. Start OpenSearch before the upgrade step.');
        $talk->say($this->system->isListening(11434)
            ? '  + The local model answers.'
            : '  . No local model. Everything works without it, except drafts and understanding sentences.');

        return $settings;
    }

    private function save(string $folder, array $settings): array
    {
        $this->store->saveSettings($folder, $settings);

        return $settings;
    }

    /**
     * A folder as typed, from anywhere: ~ is the home folder, and a relative one starts where the window did.
     */
    private function full(string $typed): string
    {
        $path = rtrim(trim($typed, " \t'\""), '/');
        if ($path === '~' || str_starts_with($path, '~/')) {
            $path = (string) getenv('HOME') . substr($path, 1);
        }

        if (!str_starts_with($path, '/')) {
            $path = getcwd() . '/' . $path;
        }

        return realpath($path) ?: $path;
    }

    private function isInsideProject(string $folder): bool
    {
        for ($current = $folder; $current !== dirname($current); $current = dirname($current)) {
            if (is_file("$current/app/etc/env.php") || is_file("$current/bin/magento")) {
                return true;
            }
        }

        return false;
    }
}
