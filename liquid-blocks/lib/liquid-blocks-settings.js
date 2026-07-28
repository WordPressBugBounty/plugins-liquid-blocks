(function($) {
    // Pro 版のみ enqueue される（判定は PHP 側の is_liquid_pro()。バッジ・Pro box の出し分けも PHP 側）

    // Recommend postbox をデフォルト閉じた状態にして開閉可能にする
    var $recommend = $('#liquid-blocks-recommend');
    var $icon = $('<span style="float:right;">▼</span>');
    $recommend.addClass('closed');
    $recommend.find('h2').append($icon);
    $recommend.find('h2').on('click', function() {
        $recommend.toggleClass('closed');
        $icon.text($recommend.hasClass('closed') ? '▼' : '▲');
    });
})(jQuery);
