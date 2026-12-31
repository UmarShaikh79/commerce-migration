/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define(['jquery', 'underscore'], function ($, _) {
    'use strict';

    /**
     * The next block of a series kept in the browser: none repeats until all were shown.
     */
    function next(blocks, rotate, key) {
        var storageKey = 'dynamic_blocks_' + rotate + '_' + key,
            seen = JSON.parse(window.localStorage.getItem(storageKey) || '[]'),
            left = _.filter(blocks, function (block) {
                return !_.contains(seen, block.id);
            }),
            chosen;

        if (!left.length) {
            seen = [];
            left = blocks;
        }

        chosen = rotate === 'shuffle' ? _.sample(left) : left[0];
        window.localStorage.setItem(storageKey, JSON.stringify(seen.concat(chosen.id)));

        return chosen;
    }

    function rotated(blocks, rotate, key) {
        if (!blocks.length || !rotate) {
            return blocks;
        }

        return [rotate === 'random' ? _.sample(blocks) : next(blocks, rotate, key)];
    }

    return function (settings, element) {
        $.getJSON(settings.url, settings.params).done(function (blocks) {
            var list = $(element).find('.banner-items');

            _.each(rotated(blocks, settings.rotate, settings.key), function (block) {
                var item = $('<li class="banner-item"></li>').attr('data-banner-id', block.id);

                // Content comes from the admin; .html() also runs the scripts it holds.
                $('<div class="banner-item-content"></div>').appendTo(item).html(block.content);
                list.append(item);
            });
            list.trigger('contentUpdated');
        });
    };
});
