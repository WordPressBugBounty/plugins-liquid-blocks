/* block-fixed */
(function () {
    // =========================
    // Editor: register custom block liquid/fixed
    // =========================
    if (
        !(
            window.wp &&
            wp.blocks &&
            wp.element &&
            wp.blockEditor &&
            wp.components &&
            wp.data &&
            wp.i18n
        )
    )
        return;

    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var useEffect = wp.element.useEffect;

    var registerBlockType = wp.blocks.registerBlockType;
    var InnerBlocks = wp.blockEditor.InnerBlocks;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var useBlockProps = wp.blockEditor.useBlockProps;

    var PanelBody = wp.components.PanelBody;
    var ToggleControl = wp.components.ToggleControl;
    var SelectControl = wp.components.SelectControl;
    var TextControl = wp.components.TextControl;
    var RangeControl = wp.components.RangeControl;

    var __ = wp.i18n.__;
    var select = wp.data.select;

    var BLOCK_NAME = "liquid/fixed";

    function makeKey() {
        return (
            "lqdfx-" +
            Date.now().toString(36) +
            "-" +
            Math.random().toString(36).slice(2, 8)
        );
    }

    registerBlockType(BLOCK_NAME, {
        apiVersion: 3,
        title: __("Fixed Follow", "liquid-blocks"),
        icon: "sticky",
        category: "liquid",
        attributes: {
            positionX: { type: "string", default: "right" },
            positionY: { type: "string", default: "bottom" },
            offsetTop: { type: "string", default: "0px" },
            offsetBottom: { type: "string", default: "0px" },
            offsetLeft: { type: "string", default: "0px" },
            offsetRight: { type: "string", default: "0px" },

            showOnScroll: { type: "boolean", default: false },
            scrollThreshold: { type: "number", default: 200 },
            scrollMode: { type: "string", default: "after" },

            closeable: { type: "boolean", default: false },
            closePersist: { type: "boolean", default: true },
            persistKey: { type: "string", default: "" },
        },
        supports: {
            html: false,
            anchor: false,
        },

        edit: function (props) {
            const hasPro = !!(window.LIQUID_PRO && window.LIQUID_PRO.enabled);

            var a = props.attributes;
            var set = props.setAttributes;

            // persistKey 自動生成（必要な時だけ）＋複製衝突を後ろ側だけ振り直す
            useEffect(
                function () {
                    if (!a.closeable || !a.closePersist) return;

                    var currentKey = (a.persistKey || "").trim();
                    if (!currentKey) {
                        set({ persistKey: makeKey() });
                        return;
                    }

                    try {
                        var blocks = select("core/block-editor").getBlocks();
                        var all = [];
                        (function walk(list) {
                            list.forEach(function (b) {
                                all.push(b);
                                if (b.innerBlocks && b.innerBlocks.length)
                                    walk(b.innerBlocks);
                            });
                        })(blocks);

                        var firstOwner = null;
                        for (var i = 0; i < all.length; i++) {
                            var b = all[i];
                            if (
                                b &&
                                b.name === BLOCK_NAME &&
                                (b.attributes.persistKey || "").trim() ===
                                    currentKey
                            ) {
                                firstOwner = b.clientId;
                                break;
                            }
                        }

                        if (firstOwner && firstOwner !== props.clientId) {
                            set({ persistKey: makeKey() });
                        }
                    } catch (e) {}
                },
                [a.closeable, a.closePersist, a.persistKey, props.clientId]
            );

            return el(
                Fragment,
                null,
                el(
                    InspectorControls,
                    null,
                    el(
                        PanelBody,
                        {
                            title: __("Fixed Follow", "liquid-blocks"),
                            initialOpen: true,
                            className: "liquid-panel",
                        },
                        el(SelectControl, {
                            label: __("Position (X)", "liquid-blocks"),
                            value: a.positionX,
                            options: [
                                {
                                    label: __("Left", "liquid-blocks"),
                                    value: "left",
                                },
                                {
                                    label: __("Right", "liquid-blocks"),
                                    value: "right",
                                },
                            ],
                            onChange: function (v) {
                                set({ positionX: v });
                            },
                        }),
                        el(SelectControl, {
                            label: __("Position (Y)", "liquid-blocks"),
                            value: a.positionY,
                            options: [
                                {
                                    label: __("Top", "liquid-blocks"),
                                    value: "top",
                                },
                                {
                                    label: __("Bottom", "liquid-blocks"),
                                    value: "bottom",
                                },
                            ],
                            onChange: function (v) {
                                set({ positionY: v });
                            },
                        }),

                        el(TextControl, {
                            label: __("Offset (top)", "liquid-blocks"),
                            value: a.offsetTop,
                            onChange: function (v) {
                                set({ offsetTop: v });
                            },
                        }),
                        el(TextControl, {
                            label: __("Offset (bottom)", "liquid-blocks"),
                            value: a.offsetBottom,
                            onChange: function (v) {
                                set({ offsetBottom: v });
                            },
                        }),
                        el(TextControl, {
                            label: __("Offset (left)", "liquid-blocks"),
                            value: a.offsetLeft,
                            onChange: function (v) {
                                set({ offsetLeft: v });
                            },
                        }),
                        el(TextControl, {
                            label: __("Offset (right)", "liquid-blocks"),
                            value: a.offsetRight,
                            onChange: function (v) {
                                set({ offsetRight: v });
                            },
                        }),

                        el("hr", null),

                        hasPro
	                    ? el(ToggleControl, {
                            label: __("Scroll to view (Pro)", "liquid-blocks"),
                            checked: !!a.showOnScroll,
                            onChange: function (v) {
                                set({ showOnScroll: !!v });
                            },
                        })
                        : el('div', { className: 'components-base-control' },
                            el('div', { className: 'components-base-control__field' },
                                el('label', { className: 'components-base-control__label liquid-inspector-label-fix' },
                                    __("Scroll to view (Pro)", "liquid-blocks")
                                )
                            )
                        ),
                        hasPro && a.showOnScroll &&
                            el(
                                Fragment,
                                null,
                                el(RangeControl, {
                                    label: __(
                                        "Scroll threshold (px)",
                                        "liquid-blocks"
                                    ),
                                    value:
                                        typeof a.scrollThreshold === "number"
                                            ? a.scrollThreshold
                                            : 200,
                                    min: 0,
                                    max: 2000,
                                    step: 10,
                                    onChange: function (v) {
                                        set({ scrollThreshold: v });
                                    },
                                }),
                                el(SelectControl, {
                                    label: __(
                                        "Display trigger",
                                        "liquid-blocks"
                                    ),
                                    value: a.scrollMode || "after",
                                    options: [
                                        {
                                            label: __(
                                                "Always show after threshold",
                                                "liquid-blocks"
                                            ),
                                            value: "after",
                                        },
                                        {
                                            label: __(
                                                "Scroll up",
                                                "liquid-blocks"
                                            ),
                                            value: "up",
                                        },
                                        {
                                            label: __(
                                                "Scroll down",
                                                "liquid-blocks"
                                            ),
                                            value: "down",
                                        },
                                    ],
                                    onChange: function (v) {
                                        set({ scrollMode: v });
                                    },
                                })
                            ),

                        el("hr", null),

                        hasPro
	                    ? el(ToggleControl, {
                            label: __("Show close button (Pro)", "liquid-blocks"),
                            checked: !!a.closeable,
                            onChange: function (v) {
                                set({ closeable: !!v });
                            },
                        })
                        : el('div', { className: 'components-base-control' },
                            el('div', { className: 'components-base-control__field' },
                                el('label', { className: 'components-base-control__label liquid-inspector-label-fix' },
                                    __("Show close button (Pro)", "liquid-blocks")
                                )
                            )
                        ),
                        a.closeable &&
                            el(ToggleControl, {
                                label: __(
                                    "Remember closed state",
                                    "liquid-blocks"
                                ),
                                checked: !!a.closePersist,
                                onChange: function (v) {
                                    set({ closePersist: !!v });
                                },
                            })
                    )
                ),
                el(
                    "div",
                    useBlockProps({ className: "liquid-fixed-editor" }),
                    el(InnerBlocks)
                )
            );
        },

        save: function () {
            return el(InnerBlocks.Content);
        },
    });
})();
