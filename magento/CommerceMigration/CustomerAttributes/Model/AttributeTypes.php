<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Model;

/**
 * The input types and forms this module manages.
 */
class AttributeTypes
{
    public const CUSTOMER = 'customer';

    public const ADDRESS = 'customer_address';

    /** Input type to the column type its values are stored in. */
    public const BACKEND = [
        'text' => 'varchar',
        'textarea' => 'text',
        'multiline' => 'text',
        'date' => 'datetime',
        'boolean' => 'int',
        'select' => 'int',
        'multiselect' => 'varchar',
        'file' => 'varchar',
        'image' => 'varchar',
    ];

    /** Inputs whose typed text can be checked and filtered. */
    public const TEXT = ['text', 'textarea', 'multiline'];

    /** Text checks an administrator can choose, by input. */
    public const CHECKS = [
        'alphanumeric', 'alphanum-with-spaces', 'numeric', 'alpha', 'url', 'email',
    ];

    public const FILTERS = ['striptags', 'escapehtml'];

    public const FORMS = [
        self::CUSTOMER => [
            'adminhtml_customer' => 'Admin customer page',
            'customer_account_create' => 'Registration',
            'customer_account_edit' => 'Account edit',
            'adminhtml_checkout' => 'Admin order creation',
        ],
        self::ADDRESS => [
            'adminhtml_customer_address' => 'Admin address',
            'customer_address_edit' => 'Account address',
            'customer_register_address' => 'Registration and checkout address',
        ],
    ];
}
