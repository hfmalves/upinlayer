<?php /** Theme editor toolbar. @var array $labels @var bool $source Adds the HTML code button. */
$toolGroups = [
    ['undo' => 'arrow-counterclockwise', 'redo' => 'arrow-clockwise'],
    ['bold' => 'type-bold', 'italic' => 'type-italic', 'underline' => 'type-underline'],
    ['bulletList' => 'list-ul'],
    ['link' => 'link-45deg', 'unlink' => 'link', 'image' => 'image'],
    ['clear' => 'eraser'],
];
?>
<div class="ah-editor-toolbar" role="group" aria-label="<?= esc($labels['formatting'], 'attr') ?>">
    <div class="ah-editor-tools">
        <?php if ($source): ?>
            <div class="ah-editor-tool-group">
                <select
                    class="form-select form-select-sm ah-editor-select"
                    data-editor-select="heading"
                    aria-label="<?= esc($labels['text_style'], 'attr') ?>"
                >
                    <option value=""><?= esc($labels['paragraph']) ?></option>
                    <?php foreach ([1, 2, 3] as $level): ?>
                        <option value="<?= $level ?>"><?= esc($labels['heading']) ?> <?= $level ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>
        <?php foreach ($toolGroups as $tools): ?>
            <div class="ah-editor-tool-group">
                <?php foreach ($tools as $command => $icon): ?>
                    <button
                        type="button"
                        class="btn ah-editor-tool"
                        data-editor-command="<?= $command ?>"
                        aria-label="<?= esc($labels['tools'][$command], 'attr') ?>"
                        title="<?= esc($labels['tools'][$command], 'attr') ?>"<?= in_array($command, ['bold', 'italic', 'underline', 'bulletList', 'link'], true) ? ' aria-pressed="false"' : '' ?>
                    >
                        <i class="bi bi-<?= $icon ?>" aria-hidden="true"></i>
                    </button>
                <?php endforeach ?>
            </div>
        <?php endforeach ?>
        <?php if ($source): ?>
            <button
                type="button"
                class="btn ah-editor-tool ah-editor-tool-labeled ms-auto"
                data-template-source
                aria-pressed="false"
            >
                <i class="bi bi-code-slash" aria-hidden="true"></i> HTML
            </button>
        <?php endif ?>
    </div>
</div>
