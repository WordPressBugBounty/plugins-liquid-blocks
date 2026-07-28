'use strict';

// registerFormatType（block.js から分離。wp-edit-post 非依存のため
// 新ウィジェットエディターでも読み込める）
var _wp$richText = wp.richText,
    registerFormatType = _wp$richText.registerFormatType,
    toggleFormat = _wp$richText.toggleFormat;
var RichTextToolbarButton = wp.blockEditor.RichTextToolbarButton;
var __ = wp.i18n.__;

// mark
var LiquidCustomButtonMark = function LiquidCustomButtonMark(props) {
    return React.createElement(RichTextToolbarButton, {
        icon: 'edit',
        title: __('Mark', 'liquid-blocks'),
        onClick: function onClick() {
            props.onChange(toggleFormat(props.value, { type: 'liquid-blocks-format/mark' }));
        },
        isActive: props.isActive
    });
};
registerFormatType('liquid-blocks-format/mark', {
    title: __('Mark', 'liquid-blocks'),
    tagName: 'mark',
    className: 'liquid_blocks_format_mark',
    edit: LiquidCustomButtonMark
});

// big
var LiquidCustomButtonBig = function LiquidCustomButtonBig(props) {
    return React.createElement(RichTextToolbarButton, {
        icon: 'editor-textcolor',
        title: __('Big', 'liquid-blocks'),
        onClick: function onClick() {
            props.onChange(toggleFormat(props.value, { type: 'liquid-blocks-format/big' }));
        },
        isActive: props.isActive
    });
};
registerFormatType('liquid-blocks-format/big', {
    title: __('Big', 'liquid-blocks'),
    tagName: 'big',
    className: 'liquid_blocks_format_big',
    edit: LiquidCustomButtonBig
});

// small
var LiquidCustomButtonSmall = function LiquidCustomButtonSmall(props) {
    return React.createElement(RichTextToolbarButton, {
        icon: 'editor-textcolor',
        title: __('Small', 'liquid-blocks'),
        onClick: function onClick() {
            props.onChange(toggleFormat(props.value, { type: 'liquid-blocks-format/small' }));
        },
        isActive: props.isActive
    });
};
registerFormatType('liquid-blocks-format/small', {
    title: __('Small', 'liquid-blocks'),
    tagName: 'small',
    className: 'liquid_blocks_format_small',
    edit: LiquidCustomButtonSmall
});

// underline
var LiquidButtonUnderline = function LiquidButtonUnderline(props) {
    return React.createElement(RichTextToolbarButton, {
        icon: 'editor-underline',
        title: __('Underline', 'liquid-blocks'),
        onClick: function onClick() {
            props.onChange(toggleFormat(props.value, { type: 'liquid-blocks-format/underline' }));
        },
        isActive: props.isActive
    });
};
registerFormatType('liquid-blocks-format/underline', {
    title: __('Underline', 'liquid-blocks'),
    tagName: 'u',
    className: 'liquid_blocks_format_underline',
    edit: LiquidButtonUnderline
});
