/* block-table */
(function (wp) {
    const { addFilter } = wp.hooks;
    const { createHigherOrderComponent } = wp.compose;
    const {
        Fragment,
        createElement: el,
        cloneElement,
        Children,
        useEffect,
    } = wp.element;
    const { InspectorControls } = wp.blockEditor || wp.editor;
    const { PanelBody, TextControl, Notice } = wp.components;
    const { __ } = wp.i18n;

    const LBS = window.LiquidBlocksBlockTableSettings || {};
    const HAS_BP = !!LBS.hasContentSize;
    const BP = (LBS.breakpoint || "").trim(); // theme.json layout.contentSize

    // --- core/table に attribute を追加 ---
    addFilter(
        "blocks.registerBlockType",
        "liquid-blocks/block-table/attr",
        function (settings, name) {
            if (name !== "core/table") return settings;

            settings.attributes = Object.assign({}, settings.attributes, {
                // 旧互換（columnWidths を保存していた場合）
                columnWidths: { type: "string", default: "" },

                // PC / モバイル
                liquidBlocksColumnWidthsDesktop: {
                    type: "string",
                    default: "",
                },
                liquidBlocksColumnWidthsMobile: { type: "string", default: "" },

                // CSSスコープ用ID
                liquidBlocksTableId: { type: "string", default: "" },
            });

            return settings;
        }
    );

    function parseWidths(str) {
        if (!str) return [];
        return str
            .split(/[,|\/\s]+/)
            .map((s) => (s || "").trim())
            .filter(Boolean)
            .map((s) => {
                if (s.toLowerCase() === "auto") return null;
                const n = parseFloat(String(s).replace("%", ""));
                if (!isFinite(n) || n <= 0) return null;
                return n;
            });
    }

    function buildWidthsCSS(tableSel, widths) {
        if (!tableSel || !widths || !widths.length) return "";
        let css = `${tableSel}{table-layout:fixed !important;width:100% !important;}`;

        widths.forEach((w, i) => {
            if (!w) return; // auto/null はスキップ
            const n = i + 1;
            const cellSel = [
                `${tableSel} > thead > tr > :nth-child(${n})`,
                `${tableSel} > tbody > tr > :nth-child(${n})`,
                `${tableSel} > tfoot > tr > :nth-child(${n})`,
            ].join(",");
            css += `${cellSel}{width:${w}% !important;max-width:${w}% !important;}`;
        });

        return css;
    }

    function buildResponsiveCSS(scopeTableSel, deskWidths, mobWidths) {
        let css = "";
        if (deskWidths && deskWidths.length)
            css += buildWidthsCSS(scopeTableSel, deskWidths);

        if (HAS_BP && BP && mobWidths && mobWidths.length) {
            css += `@media (max-width:${BP}){${buildWidthsCSS(
                scopeTableSel,
                mobWidths
            )}}`;
        }
        return css;
    }

    // --- サイドバーUI + エディター表示用CSS ---
    const withInspector = createHigherOrderComponent(function (BlockEdit) {
        return function (props) {
            if (props.name !== "core/table") return el(BlockEdit, props);

            const { attributes, setAttributes, clientId } = props;

            // 1) スコープIDを確実に保持（保存HTMLでも使う）
            useEffect(() => {
                if (!attributes.liquidBlocksTableId) {
                    const short = String(clientId || "")
                        .replace(/-/g, "")
                        .slice(0, 10);
                    setAttributes({ liquidBlocksTableId: "lbt-" + short });
                }
                // eslint-disable-next-line react-hooks/exhaustive-deps
            }, []);

            // 2) 旧 attribute を desktop に移行（1回だけ）
            useEffect(() => {
                if (
                    !attributes.liquidBlocksColumnWidthsDesktop &&
                    attributes.columnWidths
                ) {
                    setAttributes({
                        liquidBlocksColumnWidthsDesktop:
                            attributes.columnWidths,
                        columnWidths: "",
                    });
                }
                // eslint-disable-next-line react-hooks/exhaustive-deps
            }, []);

            const deskVal = attributes.liquidBlocksColumnWidthsDesktop || "";
            const mobVal = attributes.liquidBlocksColumnWidthsMobile || "";

            // 列数推定（body 1行目）
            let colCount = 0;
            try {
                colCount = attributes.body?.[0]?.cells?.length || 0;
            } catch (e) {}

            const deskWidths = parseWidths(deskVal);
            const mobWidths = parseWidths(mobVal);

            // エディター内は #block-<clientId> にスコープ
            const editorTableSel = `#block-${clientId} table`;
            const editorCSS = buildResponsiveCSS(
                editorTableSel,
                deskWidths,
                mobWidths
            );

            return el(
                Fragment,
                {},
                el(BlockEdit, props),

                // エディター表示用（このブロックの中だけに列幅を適用）
                editorCSS
                    ? el("style", {
                          key: "liquid-blocks-block-table-editor-colwidths",
                          dangerouslySetInnerHTML: { __html: editorCSS },
                      })
                    : null,

                el(
                    InspectorControls,
                    {},
                    el(
                        PanelBody,
                        {
                            title: __("Column width（%）", "liquid-blocks"),
                            initialOpen: true,
                            className: 'liquid-panel'
                        },

                        el(TextControl, {
                            help:
                                __(
                                    "e.g. 20,30,auto",
                                    "liquid-blocks"
                                ),
                            value: deskVal,
                            onChange: function (v) {
                                const upd = {
                                    liquidBlocksColumnWidthsDesktop: v,
                                };
                                if (v && v.trim()) upd.hasFixedLayout = true;
                                setAttributes(upd);
                            },
                        }),

                        // theme.json の contentSize があるときだけモバイル設定を表示
                        HAS_BP && BP
                            ? el(TextControl, {
                                  label: __(
                                      "Mobile > " + BP,
                                      "liquid-blocks"
                                  ),
                                  value: mobVal,
                                  onChange: function (v) {
                                      const upd = {
                                          liquidBlocksColumnWidthsMobile: v,
                                      };
                                      if (v && v.trim())
                                          upd.hasFixedLayout = true;
                                      setAttributes(upd);
                                  },
                              })
                            : null,

                        HAS_BP && BP
                            ? el(
                                  Notice,
                                  { status: "info", isDismissible: false },
                                  __(
                                      "Breakpoint: layout.contentSize in theme.json",
                                      "liquid-blocks"
                                  )
                              )
                            : el(
                                  Notice,
                                  { status: "info", isDismissible: false },
                                  __(
                                      "Mobile width: requires layout.contentSize in theme.json",
                                      "liquid-blocks"
                                  )
                              )
                    )
                )
            );
        };
    }, "withInspector");

    addFilter(
        "editor.BlockEdit",
        "liquid-blocks/block-table/inspector",
        withInspector
    );

    // --- 保存HTML（フロント）へCSSを埋め込み ---
    addFilter(
        "blocks.getSaveElement",
        "liquid-blocks/block-table/save",
        function (element, blockType, attrs) {
            if (blockType.name !== "core/table") return element;

            // 旧互換
            const deskStr =
                attrs.liquidBlocksColumnWidthsDesktop ||
                attrs.columnWidths ||
                "";
            const mobStr = attrs.liquidBlocksColumnWidthsMobile || "";

            const deskWidths = parseWidths(deskStr);
            const mobWidths = parseWidths(mobStr);

            if (!deskWidths.length && !(HAS_BP && BP && mobWidths.length))
                return element;

            const id = (attrs.liquidBlocksTableId || "").trim();
            if (!id) return element;

            // figure に data 属性を付与してスコープ
            const scopeSel = `[data-liquid-blocks-table="${id}"] table`;
            const frontCSS = buildResponsiveCSS(
                scopeSel,
                deskWidths,
                mobWidths
            );

            const figChildren = Children.toArray(element.props.children);

            const nextFigChildren = [
                el("style", {
                    key: "liquid-blocks-block-table-front-style",
                    dangerouslySetInnerHTML: { __html: frontCSS },
                }),
                ...figChildren,
            ];

            return cloneElement(
                element,
                { "data-liquid-blocks-table": id },
                nextFigChildren
            );
        }
    );
})(window.wp);
