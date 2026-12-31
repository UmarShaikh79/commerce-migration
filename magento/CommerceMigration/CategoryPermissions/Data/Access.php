<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Data;

/**
 * What a visitor may do in one category.
 */
class Access
{
    /** @var bool */
    private bool $view;

    /** @var bool */
    private bool $price;

    /** @var bool */
    private bool $checkout;

    /**
     * Constructor.
     *
     * @param bool $view
     * @param bool $price
     * @param bool $checkout
     */
    public function __construct(bool $view = true, bool $price = true, bool $checkout = true)
    {
        $this->view = $view;
        $this->price = $price;
        $this->checkout = $checkout;
    }

    /**
     * Whether the category and its products are shown.
     *
     * @return bool
     */
    public function canView(): bool
    {
        return $this->view;
    }

    /**
     * Whether prices are shown.
     *
     * @return bool
     */
    public function canSeePrice(): bool
    {
        return $this->price;
    }

    /**
     * Whether its products can be bought.
     *
     * @return bool
     */
    public function canBuy(): bool
    {
        return $this->checkout;
    }
}
