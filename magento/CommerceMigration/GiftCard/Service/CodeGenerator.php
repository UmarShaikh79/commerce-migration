<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Model\Config;

/**
 * Makes one code as the settings describe it. Codes are money, so they come from a secure random source.
 */
class CodeGenerator
{
    /** Letters and digits that are not mistaken for one another when read aloud or typed. */
    private const ALPHABETS = [
        'alphanum' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789',
        'alpha' => 'ABCDEFGHJKLMNPQRSTUVWXYZ',
        'num' => '0123456789',
    ];

    private const SHORTEST = 8;

    /** @var \CommerceMigration\GiftCard\Model\Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * Generate.
     *
     * @return string
     */
    public function generate(): string
    {
        $alphabet = self::ALPHABETS[$this->config->getCodeFormat()] ?? self::ALPHABETS['alphanum'];
        $length = max(self::SHORTEST, $this->config->getCodeLength());
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        $split = $this->config->getCodeSplit();
        if ($split > 0) {
            $code = implode('-', str_split($code, $split));
        }

        return $this->config->getCodePrefix() . $code . $this->config->getCodeSuffix();
    }
}
