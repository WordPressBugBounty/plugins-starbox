var abh_loadbox_loaded = false;

/**
 * This theme hangs in the left margin of the text. Where a page layout leaves no margin there,
 * the box would be outside the screen: move it next to the text, or above it on small screens.
 */
function abh_keepVisible() {
    jQuery('.abh_box_topstar, .abh_box_topstar-round').each(function () {
        var box = jQuery(this), tab = box.find('.abh_tab_content').first();
        if (!tab.length || tab.offset().left >= 0) {
            return;
        }
        var next = box.next(), shift = next.length ? next.offset().left - box.offset().left : 0;
        if (next.length && next.offset().left - 125 >= 0) {
            tab.css('left', (shift - 125) + 'px');
        } else {
            box.css({position: 'relative', width: 'auto', height: 'auto', 'max-width': next.length ? next.outerWidth() + 'px' : '100%', 'margin-left': shift + 'px'});
            tab.css({position: 'relative', left: 0, top: 0, 'min-height': 0, 'margin-bottom': '20px'});
            tab.find('.abh_image').css({position: 'static', 'float': 'none'});
            tab.find('.abh_name').each(function () {
                this.style.setProperty('margin', '6px 0 0 0', 'important');
            });
        }
    });
}

function abh_loadbox() {
    abh_loadbox_loaded = true;
    abh_keepVisible();
    jQuery(".abh_tab_content").mouseenter(function () {
        jQuery(this).find(".abh_social").stop().fadeIn('slow');
    }).mouseleave(function () {
        jQuery(this).find(".abh_social").stop().fadeOut('fast');
    });
}

jQuery(document).ready(function () {
    if (abh_loadbox_loaded === false)
        abh_loadbox();
});
var abh_timeout_loadbox = setTimeout(function () {
    if (abh_loadbox_loaded === false)
        abh_loadbox(); else
        clearTimeout(abh_timeout_loadbox);
}, 1000);