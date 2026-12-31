/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define(['jquery', 'mage/translate', 'Magento_Ui/js/modal/confirm'], function ($, $t, confirm) {
    'use strict';

    var YES_NO = [['0', $t('No')], ['1', $t('Yes')]],
        VISIBILITY = [['0', $t('Use Parent')], ['1', $t('Yes')], ['2', $t('No')]],
        CHAPTER = [['', $t('No')], ['chapter', $t('Chapter')], ['section', $t('Section')], ['both', $t('Both')]],
        BRIEF = [['1', $t('Only Children')], ['0', $t('Neighbours and Children')]],
        ORDERED = [['0', $t('Unordered')], ['1', $t('Ordered')]],
        STYLES = [
            ['', $t('Default')], ['1', $t('Numbers (1, 2, 3, ...)')], ['a', $t('Lower Alpha (a, b, c, ...)')],
            ['A', $t('Upper Alpha (A, B, C, ...)')], ['i', $t('Lower Roman (i, ii, iii, ...)')],
            ['I', $t('Upper Roman (I, II, III, ...)')], ['circle', $t('Circle')], ['disc', $t('Disc')],
            ['square', $t('Square')]
        ];

    return function (config, element) {
        var $editor = $(element),
            $tree = $editor.find('[data-tree]'),
            $properties = $editor.find('[data-properties]'),
            nodes = config.nodes.slice(),
            pages = {},
            removed = [],
            selected = null,
            dragged = null,
            created = 0;

        config.pages.forEach(function (page) {
            pages[page.id] = page;
        });

        function find(id) {
            return nodes.filter(function (node) {
                return node.id === id;
            })[0] || null;
        }

        function children(parent) {
            return nodes.filter(function (node) {
                return node.parent === parent;
            }).sort(function (a, b) {
                return a.sort_order - b.sort_order;
            });
        }

        function renumber(parent) {
            children(parent).forEach(function (node, index) {
                node.sort_order = index;
            });
        }

        function title(node) {
            return node.page_id ? (pages[node.page_id] || {}).title : node.label;
        }

        function slug(node) {
            return node.page_id ? (pages[node.page_id] || {}).identifier : node.identifier;
        }

        function isBelow(node, ancestor) {
            while (node) {
                if (node.id === ancestor.id) {
                    return true;
                }
                node = find(node.parent);
            }

            return false;
        }

        function move(node, parent, before) {
            var siblings, at;

            if (parent && isBelow(find(parent), node) || before && before.id === node.id) {
                return;
            }

            renumber(node.parent);
            node.parent = parent;
            siblings = children(parent).filter(function (other) {
                return other.id !== node.id;
            });
            at = before ? siblings.indexOf(before) : siblings.length;
            siblings.splice(at, 0, node);
            siblings.forEach(function (other, index) {
                other.sort_order = index;
            });
            draw();
        }

        function remove(node) {
            children(node.id).forEach(remove);
            if (node.id.charAt(0) !== '_') {
                removed.push(node.id);
            }
            nodes.splice(nodes.indexOf(node), 1);
        }

        function add(data) {
            var parent = selected ? selected.id : '',
                node = $.extend({
                    id: '_' + (++created),
                    parent: parent,
                    page_id: 0,
                    label: '',
                    identifier: '',
                    sort_order: children(parent).length,
                    settings: {}
                }, data);

            nodes.push(node);
        }

        function button(text, label, action) {
            return $('<button type="button" class="action-tertiary"/>').text(text).attr('title', label)
                .on('click', function (event) {
                    event.stopPropagation();
                    action();
                });
        }

        function step(node, offset) {
            var siblings = children(node.parent),
                at = siblings.indexOf(node) + offset;

            if (at < 0 || at >= siblings.length) {
                return;
            }

            move(node, node.parent, offset < 0 ? siblings[at] : siblings[at + 1] || null);
        }

        function indent(node) {
            var siblings = children(node.parent),
                previous = siblings[siblings.indexOf(node) - 1];

            if (previous) {
                move(node, previous.id, null);
            }
        }

        function outdent(node) {
            var parent = find(node.parent),
                siblings;

            if (!parent) {
                return;
            }

            siblings = children(parent.parent);
            move(node, parent.parent, siblings[siblings.indexOf(parent) + 1] || null);
        }

        function droppable($target, onDrop) {
            $target.on('dragover', function (event) {
                event.preventDefault();
                event.stopPropagation();
                $target.addClass('over');
            }).on('dragleave', function () {
                $target.removeClass('over');
            }).on('drop', function (event) {
                event.preventDefault();
                event.stopPropagation();
                if (dragged) {
                    onDrop(dragged);
                }
            });
        }

        function item(node) {
            var $item = $('<li/>').attr('data-id', node.id),
                $gap = $('<div class="cms-tree-gap"/>'),
                $row = $('<div class="cms-tree-row" draggable="true"/>')
                    .toggleClass('selected', !!selected && selected.id === node.id)
                    .toggleClass('folder', !node.page_id),
                $list = $('<ul class="cms-tree-list"/>');

            $('<span class="cms-tree-title"/>').text(title(node)).appendTo($row);
            $('<span class="cms-tree-url"/>').text('/' + slug(node)).appendTo($row);
            $row.append(
                button('↑', $t('Move up'), function () {
                    step(node, -1);
                }),
                button('↓', $t('Move down'), function () {
                    step(node, 1);
                }),
                button('→', $t('Put below the node above'), function () {
                    indent(node);
                }),
                button('←', $t('Move one level up'), function () {
                    outdent(node);
                }),
                button('×', $t('Remove from tree.'), function () {
                    remove(node);
                    selected = null;
                    renumber(node.parent);
                    draw();
                })
            );
            $row.on('click', function () {
                selected = selected && selected.id === node.id ? null : node;
                draw();
            }).on('dragstart', function (event) {
                dragged = node;
                event.originalEvent.dataTransfer.setData('text/plain', node.id);
            });
            droppable($row, function (moved) {
                move(moved, node.id, null);
            });
            droppable($gap, function (moved) {
                move(moved, node.parent, node);
            });
            children(node.id).forEach(function (child) {
                $list.append(item(child));
            });

            return $item.append($gap, $row, $list);
        }

        function choice(node, name, label, options) {
            var $field = $('<label class="cms-tree-field"/>').append($('<span/>').text(label)),
                $select = $('<select class="admin__control-select"/>').attr('data-setting', name),
                value = node.settings[name];

            options.forEach(function (option) {
                $select.append($('<option/>').val(option[0]).text(option[1]));
            });
            $select.val(value === undefined || value === null ? options[0][0] : String(value));
            $select.on('change', function () {
                node.settings[name] = $select.val();
                if (name === 'menu_visibility' || name === 'pager_visibility') {
                    showProperties();
                }
            });

            return $field.append($select);
        }

        function number(node, name, label) {
            var $input = $('<input type="number" min="0" class="admin__control-text"/>').attr('data-setting', name)
                .val(node.settings[name] || 0);

            $input.on('input', function () {
                node.settings[name] = $input.val();
            });

            return $('<label class="cms-tree-field"/>').append($('<span/>').text(label), $input);
        }

        function text(node, name, label) {
            var $input = $('<input type="text" class="admin__control-text"/>').attr('data-node-field', name)
                .val(node[name]);

            $input.on('change', function () {
                node[name] = $input.val();
                draw();
            });

            return $('<label class="cms-tree-field"/>').append($('<span/>').text(label), $input);
        }

        function heading(label) {
            return $('<h3/>').text(label);
        }

        function showProperties() {
            var node = selected,
                layouts = [['', $t('Default')]],
                top;

            $properties.empty();
            if (!node) {
                $properties.append($('<p class="cms-tree-note"/>').text(
                    $t('Select a node to see its properties. New nodes go below the selected one, else to the top.')
                ));

                return;
            }

            top = !node.parent;
            config.layouts.forEach(function (layout) {
                layouts.push([layout.value, layout.label]);
            });

            $properties.append(heading(node.page_id ? $t('Page Properties') : $t('Node Properties')));
            if (node.page_id) {
                $properties.append($('<p/>').text(title(node) + ' (/' + slug(node) + ')'));
            } else {
                $properties.append(text(node, 'label', $t('Title')), text(node, 'identifier', $t('URL Key')));
            }

            if (config.withMeta) {
                $properties.append(heading($t('Render Metadata in HTML Head.')));
                if (top) {
                    $properties.append(
                        choice(node, 'meta_first_last', $t('First'), YES_NO),
                        choice(node, 'meta_next_previous', $t('Next/Previous'), YES_NO),
                        choice(node, 'meta_cs_enabled', $t('Enable Chapter/Section'), YES_NO)
                    );
                }
                $properties.append(choice(node, 'meta_chapter_section', $t('Chapter/Section'), CHAPTER));
            }

            $properties.append(
                heading($t('Pagination Options for Nested Pages')),
                choice(node, 'pager_visibility', $t('Enable Pagination'), VISIBILITY)
            );
            if (String(node.settings.pager_visibility) === '1') {
                $properties.append(
                    number(node, 'pager_frame', $t('Frame')),
                    number(node, 'pager_jump', $t('Frame Skip'))
                );
            }

            $properties.append(heading($t('Page Navigation Menu Options')));
            $properties.append(choice(node, 'menu_excluded', $t('Exclude from Navigation Menu'), YES_NO));
            if (top) {
                $properties.append(choice(node, 'menu_visibility', $t('Show in navigation menu.'), YES_NO));
                if (String(node.settings.menu_visibility) === '1') {
                    $properties.append(
                        choice(node, 'menu_layout', $t('Menu Layout'), layouts),
                        choice(node, 'menu_brief', $t('Menu Detalization'), BRIEF),
                        number(node, 'menu_levels_down', $t('Maximal Depth')),
                        choice(node, 'menu_ordered', $t('List Type'), ORDERED),
                        choice(node, 'menu_list_type', $t('List Style'), STYLES)
                    );
                }
            }

            $properties.append(heading($t('Main Navigation Menu Options')));
            $properties.append(top
                ? choice(node, 'top_menu_visibility', $t('Show in navigation menu.'), YES_NO)
                : choice(node, 'top_menu_excluded', $t('Exclude from Navigation Menu'), YES_NO));
        }

        function showPages() {
            var search = String($editor.find('[data-page-filter]').val()).toLowerCase(),
                $list = $editor.find('[data-pages]'),
                ticked = $list.find(':checked').map(function () {
                    return this.value;
                }).get();

            $list.empty();
            config.pages.forEach(function (page) {
                var name = page.title + ' (/' + page.identifier + ')',
                    $box = $('<input type="checkbox"/>').val(page.id);

                $box.prop('checked', ticked.indexOf(String(page.id)) !== -1);
                $('<label/>').append($box, $('<span/>').text(name))
                    .toggle(name.toLowerCase().indexOf(search) !== -1).appendTo($list);
            });
        }

        function draw() {
            $tree.empty();
            children('').forEach(function (node) {
                $tree.append(item(node));
            });
            showProperties();
        }

        $editor.find('[data-add-node]').on('click', function () {
            var $label = $editor.find('[data-new-label]'),
                $identifier = $editor.find('[data-new-identifier]');

            if (!$label.val().trim() || !$identifier.val().trim()) {
                $label.trigger('focus');

                return;
            }

            add({label: $label.val().trim(), identifier: $identifier.val().trim()});
            $label.val('');
            $identifier.val('');
            draw();
        });

        $editor.find('[data-add-pages]').on('click', function () {
            $editor.find('[data-pages] :checked').each(function () {
                add({page_id: parseInt(this.value, 10)});
                this.checked = false;
            });
            draw();
        });

        $editor.find('[data-page-filter]').on('input', showPages);

        $editor.find('#cms-tree-scope').on('change', function () {
            var parts = this.value.split(':');

            window.location = $(this).data('url') + 'scope/' + parts[0] + '/id/' + parts[1] + '/';
        });

        $editor.find('#cms-tree-form').on('submit', function () {
            $(this).find('[name="nodes"]').val(JSON.stringify(nodes));
            $(this).find('[name="removed"]').val(removed.join(','));
        });

        $editor.find('[data-use-parent]').on('click', function () {
            $editor.find('[name="use_parent"]').val(1);
            $editor.find('#cms-tree-form').trigger('submit');
        });

        $editor.find('[data-scope-action]').on('submit', function (event) {
            var form = this;

            event.preventDefault();
            confirm({
                content: $(form).data('scope-action') === 'copy'
                    ? $t('The hierarchies of the chosen places are replaced. Continue?')
                    : $t('The hierarchies of the chosen places are deleted. Continue?'),
                actions: {
                    confirm: function () {
                        form.submit();
                    }
                }
            });
        });

        showPages();
        draw();
    };
});
