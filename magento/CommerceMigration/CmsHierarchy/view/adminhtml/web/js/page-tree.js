/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define(['jquery'], function ($) {
    'use strict';

    /**
     * Keeps the hidden fields of the page form in step with the ticked nodes. The form draws the tree section
     * after the page has loaded, so the handler sits on the document.
     */
    $(document).on('change input', '#cms-page-tree [data-node], #cms-page-tree [data-sort], [data-tree-root]',
        function () {
            var $tree = $('#cms-page-tree'),
                chosen = {};

            $tree.find('[data-node]:checked').each(function () {
                var id = $(this).data('node');

                chosen[id] = parseInt($tree.find('[data-sort="' + id + '"]').val(), 10) || 0;
            });
            $tree.find('#hierarchy_nodes').val(JSON.stringify(chosen)).trigger('change');
            $tree.find('#hierarchy_root').val($tree.find('[data-tree-root]').is(':checked') ? 1 : 0)
                .trigger('change');
        });
});
