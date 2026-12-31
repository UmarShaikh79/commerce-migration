<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Plugin;

use Magento\Framework\View\FileSystem;

/**
 * Widgets are stored under the class name Commerce uses. When the admin saves one, the template has to be
 * looked for in this module, or the widget is stored without its place in the layout.
 */
class FindWidgetTemplate
{
    private const STORED_MODULE = 'Magento_VersionsCms';

    private const OWN_MODULE = 'CommerceMigration_CmsHierarchy';

    /**
     * Looks in this module for the templates of the stored module name.
     *
     * @param FileSystem $subject
     * @param string $fileId
     * @param array<string,mixed> $params
     * @return array<int, mixed>
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeGetTemplateFileName(FileSystem $subject, $fileId, array $params = []): array
    {
        if (($params['module'] ?? '') === self::STORED_MODULE) {
            $params['module'] = self::OWN_MODULE;
        }

        return [$fileId, $params];
    }
}
