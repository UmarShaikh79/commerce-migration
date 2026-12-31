<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Data\Safety\SafetyContext;

/**
 * settings.safety.endpoints: scripts in text settings that load from, or report to, an outside host are removed.
 * The rest of the text stays, so the pages look as they did.
 */
class ScriptRule extends AbstractSafetyRule
{
    public const SCRIPT = '#<script\\b[^>]*?(?:/>|>.*?</script\\s*>)#is';

    private const ENCODED_SCRIPT = '#&lt;script\b.*?&lt;/script\s*&gt;#is';

    private OutsideAddress $address;

    /** @var string[] */
    private array $libraryHosts;

    /**
     * @param OutsideAddress $address
     * @param string[] $libraryHosts Hosts that only serve code libraries.
     */
    public function __construct(OutsideAddress $address, array $libraryHosts)
    {
        $this->address = $address;
        $this->libraryHosts = $libraryHosts;
    }

    public function changes(array $entries, SafetyContext $context): array
    {
        $changes = [];
        foreach ($entries as $entry) {
            $value = (string) $entry->getValue();
            if (stripos($value, '<script') === false && stripos($value, '&lt;script') === false) {
                continue;
            }

            $safe = $this->clean($value);
            if ($safe !== $value) {
                $changes[] = $this->change($entry, $safe);
            }
        }

        return $changes;
    }

    /**
     * @param string $value HTML of a setting, a page or a block.
     * @return string The same without scripts that name an outside host.
     */
    public function clean(string $value): string
    {
        $safe = preg_replace_callback(self::SCRIPT, fn (array $match): string => $this->keep($match[0]), $value);
        $safe ??= $value;

        // Page Builder keeps the HTML of its code element encoded.
        $encoded = preg_replace_callback(
            self::ENCODED_SCRIPT,
            fn (array $match): string => $this->keep(html_entity_decode($match[0])) === '' ? '' : $match[0],
            $safe
        );

        return $encoded ?? $safe;
    }

    private function keep(string $script): string
    {
        return array_diff($this->address->hosts($script), $this->libraryHosts) === [] ? $script : '';
    }
}
