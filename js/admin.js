(function ($) {
    'use strict';

    $(function () {
        // Initialize all color pickers
        $('.umani-color-picker').wpColorPicker();

        // Initialize all code editors
        if (typeof wp !== 'undefined' && wp.codeEditor && typeof cm_settings !== 'undefined') {
            $('.umani-code-editor').each(function () {
                wp.codeEditor.initialize($(this), cm_settings);
            });
        }
    });
})(jQuery);
