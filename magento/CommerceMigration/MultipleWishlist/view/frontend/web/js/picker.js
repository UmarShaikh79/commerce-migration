/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
define(['jquery', 'Magento_Customer/js/customer-data', 'Magento_Ui/js/modal/modal'], function ($, customerData, modal) {
    'use strict';

    var LINKS = '[data-action="add-to-wishlist"], .action.towishlist';

    return function (config) {
        var section = customerData.get('multiple-wishlists');

        function lists() {
            return (section() || {}).lists || [];
        }

        // Nothing to choose: no list yet, or only one and no more allowed.
        function offers() {
            return lists().length > 1 || lists().length === 1 && section().may_create;
        }

        // Sends the link's own post once, this time naming the list, and puts the link back as it was.
        function add(link, fields) {
            var original = link.getAttribute('data-post'),
                post = JSON.parse(original);

            $.extend(post.data, fields);
            link.setAttribute('data-post', JSON.stringify(post));
            $(link).data('post', post);
            link.click();
            link.setAttribute('data-post', original);
            $(link).data('post', JSON.parse(original));
        }

        function createNew(link) {
            var form = $('<form class="multiple-wishlists-new"></form>'),
                name = $('<input type="text" class="input-text" required maxlength="255">'),
                open = $('<input type="checkbox">');

            form.append($('<label></label>').text(config.nameLabel), name)
                .append($('<label></label>').append(open, document.createTextNode(' ' + config.publicLabel)))
                .append($('<button type="submit" class="action primary"></button>').text(config.saveLabel))
                .on('submit', function (event) {
                    var fields = {'new_wishlist': name.val()};

                    event.preventDefault();

                    if (open.prop('checked')) {
                        fields['new_wishlist_public'] = 1;
                    }
                    form.modal('closeModal');
                    add(link, fields);
                });
            modal({type: 'popup', title: config.createLabel, buttons: [], closed: form.remove.bind(form)}, form);
            form.modal('openModal');
        }

        function close() {
            $('.multiple-wishlists-menu').remove();
            $('.multiple-wishlists-toggle').attr('aria-expanded', 'false');
        }

        function menu(link, toggle) {
            var box = $('<ul class="multiple-wishlists-menu"></ul>');

            function item(label, chosen) {
                $('<button type="button"></button>').text(label).on('click', function () {
                    close();
                    chosen();
                }).appendTo($('<li></li>').appendTo(box));
            }

            lists().forEach(function (list) {
                item(list.name, function () {
                    add(link, {'wishlist_id': list.id});
                });
            });

            if (section().may_create) {
                item('+ ' + config.createLabel, function () {
                    createNew(link);
                });
            }

            box.insertAfter(toggle);
            toggle.attr('aria-expanded', 'true');
        }

        // The arrow beside each "Add to Wish List"; the link itself still adds in one click.
        function decorate() {
            $(LINKS).filter('[data-post]').each(function () {
                var link = this,
                    next = $(link).next('.multiple-wishlists-toggle');

                if (!offers()) {
                    next.remove();

                    return;
                }

                if (next.length) {
                    return;
                }

                $('<button type="button" class="multiple-wishlists-toggle" aria-expanded="false">&#9662;</button>')
                    .attr('aria-label', config.chooseLabel)
                    .on('click', function (event) {
                        var toggle = $(this),
                            wasOpen = toggle.attr('aria-expanded') === 'true';

                        event.preventDefault();
                        event.stopPropagation();
                        close();

                        if (!wasOpen) {
                            menu(link, toggle);
                        }
                    })
                    .insertAfter(link);
            });
        }

        $(document).on('click', function (event) {
            if (!$(event.target).closest('.multiple-wishlists-menu').length) {
                close();
            }
        }).on('keydown', function (event) {
            if (event.key === 'Escape') {
                close();
            }
        }).on('contentUpdated', decorate);
        section.subscribe(decorate);
        decorate();
    };
});
