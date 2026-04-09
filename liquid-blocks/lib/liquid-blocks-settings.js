(function($) {
    // Pro版判定
    var isPro = !!(window.LIQUID_PRO && window.LIQUID_PRO.enabled);

    // Pro版ラベルを追加 / Pro boxを非表示
    if (isPro) {
        $('h1, .liquid-blocks-pro-ttl').first().append('<span style="display:inline-block;vertical-align:middle;background:#2271b1;color:#fff;font-size:12px;font-weight:600;line-height:1;padding:4px 8px;border-radius:3px;margin-left:8px;letter-spacing:0.05em;">PRO</span>');
        $('.liquid-blocks-pro-box').hide();

        // Recommend postbox をデフォルト閉じた状態にして開閉可能にする
        var $recommend = $('#liquid-blocks-recommend');
        var $icon = $('<span style="float:right;">▼</span>');
        $recommend.addClass('closed');
        $recommend.find('h2').append($icon);
        $recommend.find('h2').on('click', function() {
            $recommend.toggleClass('closed');
            $icon.text($recommend.hasClass('closed') ? '▼' : '▲');
        });
    }
})(jQuery);
