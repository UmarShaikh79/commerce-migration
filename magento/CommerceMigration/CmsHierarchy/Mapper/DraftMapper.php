<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Mapper;

use CommerceMigration\CmsHierarchy\Data\Draft;

/**
 * Turns what the admin tree sends into drafts, keeping only settings that are known and fit together.
 */
class DraftMapper
{
    private const PAGER_ON = 1;

    private const NUMBERS = [
        'pager_visibility', 'pager_frame', 'pager_jump', 'menu_visibility', 'menu_brief', 'menu_excluded',
        'menu_levels_down', 'top_menu_visibility', 'top_menu_excluded',
    ];

    /**
     * Maps one node.
     *
     * @param array<string,mixed> $row
     * @param bool $withMeta Whether head links are switched on; when off their stored values stay.
     * @return Draft
     */
    public function map(array $row, bool $withMeta): Draft
    {
        $draft = new Draft();
        $draft->key = (string) ($row['id'] ?? '');
        $draft->parentKey = (string) ($row['parent'] ?? '');
        $draft->pageId = empty($row['page_id']) ? null : (int) $row['page_id'];
        $draft->label = trim((string) ($row['label'] ?? ''));
        $draft->identifier = trim((string) ($row['identifier'] ?? ''));
        $draft->sortOrder = (int) ($row['sort_order'] ?? 0);
        $draft->settings = $this->settings((array) ($row['settings'] ?? []), $withMeta);

        return $draft;
    }

    /**
     * The settings to store.
     *
     * @param array<string,mixed> $given
     * @param bool $withMeta
     * @return array<string, mixed>
     */
    private function settings(array $given, bool $withMeta): array
    {
        $settings = [];
        foreach (self::NUMBERS as $name) {
            $settings[$name] = max(0, (int) ($given[$name] ?? 0));
        }

        $settings['menu_ordered'] = (int) ($given['menu_ordered'] ?? 0);
        $settings['menu_layout'] = (string) ($given['menu_layout'] ?? '') ?: null;
        $settings['menu_list_type'] = (string) ($given['menu_list_type'] ?? '') ?: null;

        if ($settings['pager_visibility'] !== self::PAGER_ON) {
            $settings['pager_frame'] = 0;
            $settings['pager_jump'] = 0;
        }

        if ($settings['menu_visibility'] === 0) {
            $settings = array_merge($settings, [
                'menu_levels_down' => 0,
                'menu_brief' => 0,
                'menu_layout' => null,
                'menu_ordered' => 0,
                'menu_list_type' => null,
            ]);
        }

        if (!$withMeta) {
            return $settings;
        }

        $chapter = (string) ($given['meta_chapter_section'] ?? '');

        return $settings + [
            'meta_first_last' => (int) !empty($given['meta_first_last']),
            'meta_next_previous' => (int) !empty($given['meta_next_previous']),
            'meta_cs_enabled' => (int) !empty($given['meta_cs_enabled']),
            'meta_chapter' => (int) in_array($chapter, ['chapter', 'both'], true),
            'meta_section' => (int) in_array($chapter, ['section', 'both'], true),
        ];
    }
}
