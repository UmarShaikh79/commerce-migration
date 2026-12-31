<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Data\Safety\SafetyContext;
use CommerceMigration\Data\Safety\SettingEntry;

/**
 * settings.safety.endpoints: addresses of outside systems are cleared, or point at this machine.
 */
class EndpointRule extends AbstractSafetyRule
{
    private OutsideAddress $address;

    /** @var string[] */
    private array $switches;

    /** @var array<string, string> */
    private array $replacements;

    /**
     * @param OutsideAddress $address
     * @param string[] $switches Paths that are turned off.
     * @param array<string, string> $replacements Path pattern => value used instead of an outside address.
     */
    public function __construct(OutsideAddress $address, array $switches, array $replacements)
    {
        $this->address = $address;
        $this->switches = $switches;
        $this->replacements = $replacements;
    }

    public function changes(array $entries, SafetyContext $context): array
    {
        $changes = [];
        foreach ($this->switches as $path) {
            array_push($changes, ...$this->force($entries, $path, '0'));
        }

        foreach ($entries as $entry) {
            if (!$this->pointsOutside($entry)) {
                continue;
            }

            $changes[] = $this->change($entry, $this->replacement((string) $entry->getPath()));
        }

        return $changes;
    }

    public function leftAlone(array $entries): array
    {
        $paths = [];
        foreach ($entries as $entry) {
            if (str_starts_with((string) $entry->getPath(), 'web/') || $this->pointsOutside($entry)) {
                continue;
            }

            // Scripts are the script rule's part; what is left is text a person has to judge.
            $text = preg_replace(ScriptRule::SCRIPT, '', $this->text($entry)) ?? '';
            if ($this->address->hosts($text) !== []) {
                $paths[(string) $entry->getPath()] = true;
            }
        }

        return array_keys($paths);
    }

    private function pointsOutside(SettingEntry $entry): bool
    {
        $path = (string) $entry->getPath();
        $value = trim($this->text($entry));
        // Base URLs belong to the URL rule.
        if ($value === '' || str_starts_with($path, 'web/') || str_starts_with($path, 'design/theme/')) {
            return false;
        }

        // Only a value that is an address as a whole. Text that merely holds a link stays, and is listed.
        if (preg_match('#^' . OutsideAddress::URL . '[^\\s<>"\']*$#i', $value, $url) === 1) {
            return !$this->address->isLocal($url[1]);
        }

        if (preg_match('#(host|hostname|server|endpoint|server_url)$#', $path) !== 1) {
            return false;
        }

        // A host name or address, not a word or a number such as a choice in a list.
        return preg_match('#^[a-z0-9_.-]+\.[a-z0-9-]+(:\d+)?$#i', $value) === 1 && !$this->address->isLocal($value);
    }

    /**
     * What the setting says: the readable form of an encrypted one.
     */
    private function text(SettingEntry $entry): string
    {
        return (string) ($entry->getPlain() ?? $entry->getValue());
    }

    private function replacement(string $path): string
    {
        foreach ($this->replacements as $pattern => $value) {
            if (preg_match('#' . $pattern . '#', $path) === 1) {
                return $value;
            }
        }

        return '';
    }
}
