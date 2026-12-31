<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Ai;

/**
 * Masks obvious secrets before any text reaches the model.
 */
class SecretRedactor
{
    public const MASK = '[REDACTED]';

    private const PATTERNS = [
        '/((?:password|passwd|secret|api_?key|token|private_?key)\w*[\'"]?\s*(?:=>|=|:)\s*)([\'"])(?:(?!\2).)+\2/i',
        '/((?:authorization[\'"]?\s*(?:=>|:)\s*[\'"]?\s*)(?:bearer|basic)\s+)()[A-Za-z0-9._~+\/=-]+/i',
        '/()()-----BEGIN [A-Z ]*PRIVATE KEY-----.*?-----END [A-Z ]*PRIVATE KEY-----/s',
    ];

    public function redact(string $text): string
    {
        foreach (self::PATTERNS as $pattern) {
            $text = (string) preg_replace($pattern, '$1$2' . self::MASK . '$2', $text);
        }

        return $text;
    }
}
