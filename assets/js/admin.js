/**
 * Easy Duplicator Admin JavaScript
 *
 * @package EasyDuplicator
 * @since 1.0.0
 */

(function ($) {
    'use strict';

    /**
     * Initialize the plugin functionality.
     */
    const EasyDuplicator = {

        /**
         * Initialize.
         */
        init: function () {
            this.bindEvents();
        },

        /**
         * Bind event handlers.
         */
        bindEvents: function () {
            // Optional: Add confirmation before duplicating
            $(document).on('click', '.row-actions .easy_duplicate a', function (e) {
                // You can uncomment this to add a confirmation dialog
                // if (!confirm(easyDuplicatorAdmin.strings.confirm)) {
                //     e.preventDefault();
                //     return false;
                // }
            });

            // Show success message after redirect (if needed)
            this.showNotifications();
        },

        /**
         * Show notifications based on URL parameters.
         */
        showNotifications: function () {
            const urlParams = new URLSearchParams(window.location.search);
            const message = urlParams.get('message');

            if (message === 'duplicated') {
                this.showNotice(easyDuplicatorAdmin.strings.success, 'success');

                // Remove the message parameter from URL
                if (window.history && window.history.replaceState) {
                    const newUrl = window.location.pathname + window.location.search.replace(/[?&]message=duplicated/, '');
                    window.history.replaceState({}, '', newUrl);
                }
            }
        },

        /**
         * Show admin notice.
         *
         * @param {string} message Message to display.
         * @param {string} type    Notice type (success, error, warning, info).
         */
        showNotice: function (message, type) {
            type = type || 'success';

            const noticeClass = type === 'error' ? 'notice-error' : 'notice-' + type;
            const notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');

            $('.wrap h1').after(notice);

            // Auto-dismiss after 5 seconds
            setTimeout(function () {
                notice.fadeOut(function () {
                    $(this).remove();
                });
            }, 5000);
        },

        /**
         * Show loading spinner.
         *
         * @param {jQuery} $element Element to append spinner to.
         * @return {jQuery} Spinner element.
         */
        showSpinner: function ($element) {
            const $spinner = $('<span class="easy-duplicator-spinner"></span>');
            $element.append($spinner);
            return $spinner;
        },

        /**
         * Remove loading spinner.
         *
         * @param {jQuery} $spinner Spinner element.
         */
        hideSpinner: function ($spinner) {
            if ($spinner && $spinner.length) {
                $spinner.remove();
            }
        }
    };

    /**
     * Initialize on document ready.
     */
    $(document).ready(function () {
        EasyDuplicator.init();
    });

    // Expose to global scope for extensibility
    window.EasyDuplicator = EasyDuplicator;

})(jQuery);