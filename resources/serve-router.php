<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

// Added beside the store's own headers when they are sent: a browser then loads nothing from another host,
// also not what a module's own JavaScript asks for.
header_register_callback(static function (): void {
    header(
        "Content-Security-Policy: default-src 'self' 'unsafe-inline' 'unsafe-eval' data: blob:; "
        . "form-action 'self'; frame-ancestors 'self'",
        false
    );
});

return require $_SERVER['DOCUMENT_ROOT'] . '/../phpserver/router.php';
