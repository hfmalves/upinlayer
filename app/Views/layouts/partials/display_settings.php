<div
    aria-labelledby="display-title"
    class="offcanvas offcanvas-end ah-display-settings"
    id="display-settings"
    tabindex="-1"
>
    <div class="offcanvas-header">
        <h2 class="offcanvas-title" id="display-title"><?= esc(lang('Shell.display_settings')) ?></h2>
        <button
            aria-label="<?= esc(lang('Shell.close_display_settings'), 'attr') ?>"
            class="btn-close"
            data-bs-dismiss="offcanvas"
            type="button"
        >
        </button>
    </div>
    <div class="offcanvas-body">
        <section class="ah-display-section">
            <h3><?= esc(lang('Shell.navigation_layout')) ?></h3>
            <div
                aria-label="<?= esc(lang('Shell.navigation_layout'), 'attr') ?>"
                class="ah-layout-options"
                role="group"
            >
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice ah-layout-choice"
                    data-appearance-key="layout"
                    data-appearance-value="vertical"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-layout-mini" data-mini-layout="vertical">
                    <span class="ah-mini-header"><i></i><i></i></span>
                    <span class="ah-mini-nav"><i></i><i></i><i></i></span>
                    <span class="ah-mini-panel"><i></i><i></i><i></i></span>
                    <span class="ah-mini-main"><i></i><i></i><i></i></span> </span><span class="ah-appearance-label"><?= esc(lang('Shell.vertical_sidebar')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice ah-layout-choice"
                    data-appearance-key="layout"
                    data-appearance-value="full"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-layout-mini" data-mini-layout="full">
                    <span class="ah-mini-header"><i></i><i></i></span>
                    <span class="ah-mini-nav"><i></i><i></i><i></i></span>
                    <span class="ah-mini-panel"><i></i><i></i><i></i></span>
                    <span class="ah-mini-main"><i></i><i></i><i></i></span> </span><span class="ah-appearance-label"><?= esc(lang('Shell.full_sidebar')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice ah-layout-choice"
                    data-appearance-key="layout"
                    data-appearance-value="horizontal"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-layout-mini" data-mini-layout="horizontal">
                    <span class="ah-mini-header"><i></i><i></i></span>
                    <span class="ah-mini-nav"><i></i><i></i><i></i></span>
                    <span class="ah-mini-panel"><i></i><i></i><i></i></span>
                    <span class="ah-mini-main"><i></i><i></i><i></i></span> </span><span class="ah-appearance-label"><?= esc(lang('Shell.horizontal_menu')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice ah-layout-choice"
                    data-appearance-key="layout"
                    data-appearance-value="horizontal-icons"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-layout-mini" data-mini-layout="horizontal-icons">
                    <span class="ah-mini-header"><i></i><i></i></span>
                    <span class="ah-mini-nav"><i></i><i></i><i></i></span>
                    <span class="ah-mini-panel"><i></i><i></i><i></i></span>
                    <span class="ah-mini-main"><i></i><i></i><i></i></span> </span><span class="ah-appearance-label"><?= esc(lang('Shell.horizontal_menu_with_stacked_icons')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice ah-layout-choice"
                    data-appearance-key="layout"
                    data-appearance-value="horizontal-full"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-layout-mini" data-mini-layout="horizontal-full">
                    <span class="ah-mini-header"><i></i><i></i></span>
                    <span class="ah-mini-nav"><i></i><i></i><i></i></span>
                    <span class="ah-mini-panel"><i></i><i></i><i></i></span>
                    <span class="ah-mini-main"><i></i><i></i><i></i></span> </span><span class="ah-appearance-label"><?= esc(lang('Shell.full_width_horizontal_menu')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice ah-layout-choice"
                    data-appearance-key="layout"
                    data-appearance-value="compact"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-layout-mini" data-mini-layout="compact">
                    <span class="ah-mini-header"><i></i><i></i></span>
                    <span class="ah-mini-nav"><i></i><i></i><i></i></span>
                    <span class="ah-mini-panel"><i></i><i></i><i></i></span>
                    <span class="ah-mini-main"><i></i><i></i><i></i></span> </span><span class="ah-appearance-label"><?= esc(lang('Shell.compact_sidebar')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice ah-layout-choice"
                    data-appearance-key="layout"
                    data-appearance-value="rail"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-layout-mini" data-mini-layout="rail">
                    <span class="ah-mini-header"><i></i><i></i></span>
                    <span class="ah-mini-nav"><i></i><i></i><i></i></span>
                    <span class="ah-mini-panel"><i></i><i></i><i></i></span>
                    <span class="ah-mini-main"><i></i><i></i><i></i></span> </span><span class="ah-appearance-label"><?= esc(lang('Shell.icon_rail')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice ah-layout-choice"
                    data-appearance-key="layout"
                    data-appearance-value="none"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-layout-mini" data-mini-layout="none">
                    <span class="ah-mini-header"><i></i><i></i></span>
                    <span class="ah-mini-nav"><i></i><i></i><i></i></span>
                    <span class="ah-mini-panel"><i></i><i></i><i></i></span>
                    <span class="ah-mini-main"><i></i><i></i><i></i></span> </span><span class="ah-appearance-label"><?= esc(lang('Shell.no_sidebar')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
            </div>
            <div class="ah-display-rail-options">
                <h4><?= esc(lang('Shell.icon_rail_labels')) ?></h4>
                <div
                    aria-label="<?= esc(lang('Shell.icon_rail_labels'), 'attr') ?>"
                    class="ah-appearance-options"
                    role="group"
                >
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice"
                        data-appearance-key="railLabels"
                        data-appearance-value="show"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-list-ul"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.icons_and_labels')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice"
                        data-appearance-key="railLabels"
                        data-appearance-value="hide"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-grid-3x3-gap"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.icons_only')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                </div>
                <h4><?= esc(lang('Shell.icon_tooltips')) ?></h4>
                <div
                    aria-label="<?= esc(lang('Shell.icon_tooltips'), 'attr') ?>"
                    class="ah-appearance-options"
                    role="group"
                >
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice"
                        data-appearance-key="railTooltips"
                        data-appearance-value="show"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-chat-square-text"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.show')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice"
                        data-appearance-key="railTooltips"
                        data-appearance-value="hide"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-eye-slash"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.hide')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                </div>
            </div>
        </section>
        <section class="ah-display-section">
            <h3><?= esc(lang('Shell.color_mode')) ?></h3>
            <div aria-label="<?= esc(lang('Shell.color_mode'), 'attr') ?>" class="ah-appearance-options" role="group">
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice"
                    data-appearance-key="theme"
                    data-appearance-value="light"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-sun"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.light')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice"
                    data-appearance-key="theme"
                    data-appearance-value="dark"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-moon-stars"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.dark')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice"
                    data-appearance-key="theme"
                    data-appearance-value="system"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-display"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.system')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
            </div>
        </section>
        <section class="ah-display-section">
            <h3><?= esc(lang('Shell.workspace_palette')) ?></h3>
            <div
                aria-label="<?= esc(lang('Shell.workspace_palette'), 'attr') ?>"
                class="ah-appearance-colors"
                role="group"
            >
                <div class="ah-swatch-grid">
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="blue"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="blue"></span><span class="ah-appearance-label"><?= esc(lang('Shell.blue')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="green"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="green"></span><span class="ah-appearance-label"><?= esc(lang('Shell.green')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="orange"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="orange"></span><span class="ah-appearance-label"><?= esc(lang('Shell.orange')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="teal"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="teal"></span><span class="ah-appearance-label"><?= esc(lang('Shell.teal')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="purple"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="purple"></span><span class="ah-appearance-label"><?= esc(lang('Shell.purple')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="red"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="red"></span><span class="ah-appearance-label"><?= esc(lang('Shell.red')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="yellow"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="yellow"></span><span class="ah-appearance-label"><?= esc(lang('Shell.yellow')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="pink"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="pink"></span><span class="ah-appearance-label"><?= esc(lang('Shell.pink')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="gray"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="gray"></span><span class="ah-appearance-label"><?= esc(lang('Shell.gray')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="black"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="black"></span><span class="ah-appearance-label"><?= esc(lang('Shell.black')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="palette"
                        data-appearance-value="white"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="white"></span><span class="ah-appearance-label"><?= esc(lang('Shell.white')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                </div>
            </div>
            <h4><?= esc(lang('Shell.sidebar_finish')) ?></h4>
            <div
                aria-label="<?= esc(lang('Shell.sidebar_finish'), 'attr') ?>"
                class="ah-appearance-options"
                role="group"
            >
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice"
                    data-appearance-key="finish"
                    data-appearance-value="gradient"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-appearance-finish" data-finish-sample="gradient"></span><span class="ah-appearance-label"><?= esc(lang('Shell.gradient')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice"
                    data-appearance-key="finish"
                    data-appearance-value="flat"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-appearance-finish" data-finish-sample="flat"></span><span class="ah-appearance-label"><?= esc(lang('Shell.flat')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
            </div>
            <div class="ah-display-white-accent">
                <h4><?= esc(lang('Shell.white_sidebar_accent')) ?></h4>
                <div
                    aria-label="<?= esc(lang('Shell.white_sidebar_accent'), 'attr') ?>"
                    class="ah-appearance-colors"
                    role="group"
                >
                    <div class="ah-swatch-grid">
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="blue"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="blue"></span><span class="ah-appearance-label"><?= esc(lang('Shell.blue')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="green"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="green"></span><span class="ah-appearance-label"><?= esc(lang('Shell.green')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="orange"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="orange"></span><span class="ah-appearance-label"><?= esc(lang('Shell.orange')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="teal"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="teal"></span><span class="ah-appearance-label"><?= esc(lang('Shell.teal')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="purple"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="purple"></span><span class="ah-appearance-label"><?= esc(lang('Shell.purple')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="red"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="red"></span><span class="ah-appearance-label"><?= esc(lang('Shell.red')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="yellow"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="yellow"></span><span class="ah-appearance-label"><?= esc(lang('Shell.yellow')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="pink"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="pink"></span><span class="ah-appearance-label"><?= esc(lang('Shell.pink')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="gray"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="gray"></span><span class="ah-appearance-label"><?= esc(lang('Shell.gray')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                        <button
                            aria-pressed="false"
                            class="btn ah-appearance-choice ah-swatch-choice"
                            data-appearance-key="accent"
                            data-appearance-value="black"
                            type="button"
                        >
                            <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="black"></span><span class="ah-appearance-label"><?= esc(lang('Shell.black')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                        </button>
                    </div>
                </div>
            </div>
        </section>
        <section class="ah-display-section">
            <h3><?= esc(lang('Shell.primary_color')) ?></h3>
            <div aria-label="<?= esc(lang('Shell.primary_color'), 'attr') ?>" class="ah-appearance-colors" role="group">
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice ah-appearance-auto"
                    data-appearance-key="primary"
                    data-appearance-value="auto"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-link-45deg"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.match_workspace')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <div class="ah-swatch-grid">
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="blue"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="blue"></span><span class="ah-appearance-label"><?= esc(lang('Shell.blue')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="green"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="green"></span><span class="ah-appearance-label"><?= esc(lang('Shell.green')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="orange"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="orange"></span><span class="ah-appearance-label"><?= esc(lang('Shell.orange')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="teal"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="teal"></span><span class="ah-appearance-label"><?= esc(lang('Shell.teal')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="purple"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="purple"></span><span class="ah-appearance-label"><?= esc(lang('Shell.purple')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="red"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="red"></span><span class="ah-appearance-label"><?= esc(lang('Shell.red')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="yellow"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="yellow"></span><span class="ah-appearance-label"><?= esc(lang('Shell.yellow')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="pink"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="pink"></span><span class="ah-appearance-label"><?= esc(lang('Shell.pink')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="gray"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="gray"></span><span class="ah-appearance-label"><?= esc(lang('Shell.gray')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                    <button
                        aria-pressed="false"
                        class="btn ah-appearance-choice ah-swatch-choice"
                        data-appearance-key="primary"
                        data-appearance-value="black"
                        type="button"
                    >
                        <span aria-hidden="true" class="ah-appearance-swatch" data-swatch="black"></span><span class="ah-appearance-label"><?= esc(lang('Shell.black')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                    </button>
                </div>
            </div>
        </section>
        <section class="ah-display-section">
            <h3><?= esc(lang('Shell.reading_direction')) ?></h3>
            <div
                aria-label="<?= esc(lang('Shell.reading_direction'), 'attr') ?>"
                class="ah-appearance-options"
                role="group"
            >
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice"
                    data-appearance-key="dir"
                    data-appearance-value="ltr"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-text-left"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.left_to_right')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
                <button
                    aria-pressed="false"
                    class="btn ah-appearance-choice"
                    data-appearance-key="dir"
                    data-appearance-value="rtl"
                    type="button"
                >
                    <span aria-hidden="true" class="ah-appearance-glyph"><i aria-hidden="true" class="bi bi-text-right"></i></span><span class="ah-appearance-label"><?= esc(lang('Shell.right_to_left')) ?></span><span class="ah-appearance-check"><i aria-hidden="true" class="bi bi-check-lg"></i></span>
                </button>
            </div>
        </section>
    </div>
    <div class="ah-display-footer">
        <button class="btn btn-outline-secondary" data-reset-settings="" type="button">
            <i aria-hidden="true" class="bi bi-arrow-counterclockwise"></i> <?= esc(lang('Shell.reset_preferences')) ?>
        </button>
    </div>
</div>
