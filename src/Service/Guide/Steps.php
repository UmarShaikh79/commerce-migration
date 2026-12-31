<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Guide;

/**
 * The steps of a migration in the only order they may run.
 */
class Steps
{
    public const TITLES = [
        'assess' => 'Read the old project',
        'code' => 'Old custom code',
        'copy' => 'Copy the database',
        'convert' => 'Convert the copy',
        'upgrade' => 'Upgrade',
        'components' => 'Check the features',
        'verify-store' => 'Check the store',
    ];

    /** The name each step has in the stage record; the first two are not in it. */
    public const STAGES = [
        'copy' => 'copy',
        'convert' => 'convert',
        'upgrade' => 'upgrade',
        'components' => 'components',
        'verify-store' => 'verify',
    ];

    /** A later step on the same database judges the earlier one, which it has changed on purpose. */
    public const JUDGED_BY = ['copy' => 'convert', 'upgrade' => 'verify-store'];
}
