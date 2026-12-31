<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Exception\CodePoolException;
use CommerceMigration\GiftCard\Model\Config;
use CommerceMigration\GiftCard\Model\ResourceModel\CodePool;

/**
 * Fills the code pool and hands out codes.
 */
class CodePoolService
{
    private const BATCH = 1000;

    /** @var \CommerceMigration\GiftCard\Model\ResourceModel\CodePool */
    private CodePool $pool;

    /** @var \CommerceMigration\GiftCard\Service\CodeGenerator */
    private CodeGenerator $generator;

    /** @var \CommerceMigration\GiftCard\Model\Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param CodePool $pool
     * @param CodeGenerator $generator
     * @param Config $config
     */
    public function __construct(CodePool $pool, CodeGenerator $generator, Config $config)
    {
        $this->pool = $pool;
        $this->generator = $generator;
        $this->config = $config;
    }

    /**
     * Adds as many new codes as the pool size setting says.
     *
     * @return int
     * @throws CodePoolException When the settings cannot produce enough different codes.
     */
    public function fill(): int
    {
        $wanted = $this->config->getPoolSize();
        $added = 0;
        while ($added < $wanted) {
            $codes = [];
            for ($i = min(self::BATCH, $wanted - $added); $i > 0; $i--) {
                $codes[] = $this->generator->generate();
            }

            $new = $this->pool->add($codes);
            if ($new === 0) {
                throw new CodePoolException(__('No new codes could be made. Increase the code length.'));
            }

            $added += $new;
        }

        return $added;
    }

    /**
     * Call inside the transaction that creates the card.
     *
     * @return string
     * @throws CodePoolException
     */
    public function take(): string
    {
        $code = $this->pool->take();
        if ($code === '') {
            throw new CodePoolException(__('No gift card code is free. Generate codes first.'));
        }

        return $code;
    }
}
