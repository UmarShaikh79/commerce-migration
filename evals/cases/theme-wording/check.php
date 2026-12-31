<?php
/**
 * Checks one eval case by running the patched code.
 *
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

$found = glob($argv[2] . '/theme-proposals/app/design/frontend/Acme/base/*/templates/account/balance.phtml');
$new = (string) file_get_contents($found[0]);
$ours = (string) file_get_contents(
    __DIR__ . '/../../../magento/CommerceMigration/RewardPoints/view/frontend/templates/account/balance.phtml'
);

// Everything our template does must still be there, and the theme's own words and classes must have arrived.
preg_match_all('#\$block->\w+\(|\bname="[^"]+"#', $ours, $must);
foreach (array_merge($must[0], ['acme-points', 'Your loyalty points']) as $piece) {
    if (!str_contains($new, $piece)) {
        echo 'Missing: ' . $piece;
        exit(1);
    }
}
