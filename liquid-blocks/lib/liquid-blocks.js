document.addEventListener('DOMContentLoaded', function () {
    const initializeSwipers = () => {
        document.querySelectorAll('.swiper').forEach(function(slider) {
            // slider要素が存在するかチェック
            if (!(slider instanceof Element)) {
                console.error("Swiper element not found or not an Element.");
                return;
            }

            const slidesPerView = slider.getAttribute('data-slides-per-view') || 1;
            const animationType = slider.getAttribute('data-animation-type') || 'slide';
            const delay = slider.getAttribute('data-delay') || 3000;
            const speed = slider.getAttribute('data-speed') || 300;
            const autoPlay = slider.getAttribute('data-autoplay') === 'true' ? { delay: parseInt(delay, 10) } : false;

            try {
                const swiper = new Swiper(slider, {
                    loop: true,
                    slidesPerView: parseFloat(slidesPerView),
                    centeredSlides: true,
                    spaceBetween: 0,
                    effect: animationType,
                    fadeEffect: {
                        crossFade: true
                    },
                    autoplay: autoPlay,
                    speed: speed,
                    keyboard: {
                        enabled: true,
                    },
                    pagination: {
                        el: slider.querySelector('.swiper-pagination'),
                        clickable: true
                    },
                    navigation: {
                        nextEl: slider.querySelector('.swiper-button-next'),
                        prevEl: slider.querySelector('.swiper-button-prev')
                    },
                });
            } catch (error) {
                console.error("Error initializing Swiper:", error);
            }
        });
    };

    // setTimeoutで100ms遅延
    setTimeout(initializeSwipers, 100);

    // または requestAnimationFrameを使ってスライダーを初期化
    // requestAnimationFrame(initializeSwipers);

    // タブブロック
    var tabBlocks = document.querySelectorAll(".liquid-tabs");
    tabBlocks.forEach(function(tabBlock) {
        var tabNav = tabBlock.querySelector(".liquid-tabs-navigation");
        var tabItems = tabNav ? tabNav.querySelectorAll(".liquid-tabs-item") : [];
        var tabContents = tabBlock.querySelectorAll(".liquid-tabs-container .liquid-tabs-tab");
        // タブのクリック処理
        tabItems.forEach(function(tabItem, index) {
            tabItem.addEventListener("click", function() {
                // すべてのタブアイテムから active クラスを除去
                tabItems.forEach(function(item) {
                    item.classList.remove("active");
                });
                // クリックされたタブに active クラスを追加
                tabItem.classList.add("active");
                // すべてのタブコンテンツを非表示にする
                tabContents.forEach(function(content) {
                    content.style.display = "none";
                });
                // 対応するタブコンテンツを表示する
                if (tabContents[index]) {
                    tabContents[index].style.display = "block";
                }
            });
        });
    
        // 初期状態：最初のタブを active にし、最初のコンテンツを表示する
        if (tabItems.length > 0 && tabContents.length > 0) {
            tabItems[0].classList.add("active");
            tabContents.forEach(function(content, i) {
                content.style.display = (i === 0 ? "block" : "none");
            });
        }
    });
      
    // Fixed block
    function getBool(val) {
        return val === true || val === "1" || val === "true";
    }

    function initFixedBlocks() {
        var nodes = document.querySelectorAll(
            ".liquid-fixed[data-liquid-fixed='1']"
        );
        if (!nodes.length) return;

        var lastY = window.pageYOffset || 0;

        function applyScrollState(node, opts) {
            var y = window.pageYOffset || 0;

            if (!opts.showOnScroll) {
                node.classList.add("liquid-fixed--shown");
                return;
            }

            if (opts.mode === "after") {
                if (y >= opts.threshold)
                    node.classList.add("liquid-fixed--shown");
                else node.classList.remove("liquid-fixed--shown");
                return;
            }

            if (y < opts.threshold) {
                node.classList.remove("liquid-fixed--shown");
                return;
            }

            if (opts.mode === "up") {
                if (y < lastY) node.classList.add("liquid-fixed--shown");
                else node.classList.remove("liquid-fixed--shown");
                return;
            }

            if (opts.mode === "down") {
                if (y > lastY) node.classList.add("liquid-fixed--shown");
                else node.classList.remove("liquid-fixed--shown");
                return;
            }

            node.classList.add("liquid-fixed--shown");
        }

        function ensureCloseButton(node, opts) {
            if (!opts.closeable) return;
            if (node.querySelector(".liquid-fixed__close")) return;

            var btn = document.createElement("button");
            btn.type = "button";
            btn.className = "liquid-fixed__close";
            btn.setAttribute("aria-label", "close");
            btn.textContent = "×";

            btn.addEventListener("click", function (e) {
                e.preventDefault();
                e.stopPropagation();
                node.classList.add("is-closed");
                if (opts.persist && opts.key) {
                    try {
                        sessionStorage.setItem(
                            "liquidFixedClosed:" + opts.key,
                            "1"
                        );
                    } catch (err) {}
                }
            });

            node.insertBefore(btn, node.firstChild);
        }

        // initial
        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            var opts = {
                showOnScroll: getBool(node.getAttribute("data-liquid-scroll")),
                threshold:
                    parseInt(
                        node.getAttribute("data-liquid-scroll-threshold") ||
                            "0",
                        10
                    ) || 0,
                mode: node.getAttribute("data-liquid-scroll-mode") || "after",
                closeable: getBool(node.getAttribute("data-liquid-close")),
                persist: getBool(
                    node.getAttribute("data-liquid-close-persist")
                ),
                key: (node.getAttribute("data-liquid-close-key") || "").trim(),
            };
            if (!opts.key) opts.persist = false;

            node.classList.add("liquid-fixed--open");
            if (opts.closeable && opts.persist && opts.key) {
                try {
                    if (
                        sessionStorage.getItem(
                            "liquidFixedClosed:" + opts.key
                        ) === "1"
                    ) {
                        node.classList.remove("liquid-fixed--open");
                        node.classList.add("is-closed");
                        continue;
                    }
                } catch (e) {}
            }

            applyScrollState(node, opts);
            ensureCloseButton(node, opts);
        }

        window.addEventListener(
            "scroll",
            function () {
                var y = window.pageYOffset || 0;

                for (var i = 0; i < nodes.length; i++) {
                    var node = nodes[i];
                    var opts = {
                        showOnScroll: getBool(
                            node.getAttribute("data-liquid-scroll")
                        ),
                        threshold:
                            parseInt(
                                node.getAttribute(
                                    "data-liquid-scroll-threshold"
                                ) || "0",
                                10
                            ) || 0,
                        mode:
                            node.getAttribute("data-liquid-scroll-mode") ||
                            "after",
                    };
                    applyScrollState(node, opts);
                }

                lastY = y;
            },
            { passive: true }
        );
    }

    function startFixedFront() {
        if (!document.body) {
            document.addEventListener("DOMContentLoaded", startFixedFront, {
                once: true,
            });
            return;
        }
        if (document.body.classList.contains("wp-admin")) return;

        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", initFixedBlocks, {
                once: true,
            });
        } else {
            initFixedBlocks();
        }
    }
    startFixedFront();

});