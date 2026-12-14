<?php
/**
 * Form chỉnh sửa nội dung tĩnh tự động theo ContentSchema.
 * @var array<string, mixed> $sectionData
 * @var array<string, mixed> $schema
 */
$key = $sectionData['key'];
$previewUrl = APP_URL . $schema['previewUrl'];

$getNested = function (array $arr, string $dotPath, mixed $default = '') {
    $cur = $arr;
    foreach (explode('.', $dotPath) as $p) {
        if (!is_array($cur) || !array_key_exists($p, $cur)) {
            return $default;
        }
        $cur = $cur[$p];
    }
    return $cur;
};
?>
<div class="w-full">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 text-sm">
        <span class="text-paragraph">
            <?= e($t('admin.updated_at_label')) ?> <strong class="text-dark"><?= e($sectionData['updated_at']) ?></strong>
        </span>
        <a href="<?= e($previewUrl) ?>" target="_blank" class="admin-btn-ghost text-xs px-3.5 py-1.5 no-underline">
            <?= e($t('admin.preview_website')) ?>
        </a>
    </div>

    <div class="admin-card p-6">
        <div class="mb-5">
            <label class="admin-label" for="content-language"><?= e($t('translation.language')) ?></label>
            <select id="content-language" class="admin-input" onchange="window.location.href='<?= e(APP_URL . '/admin/contents/edit/' . $key) ?>?language_code=' + encodeURIComponent(this.value)">
                <?php foreach ($languages as $option): ?>
                    <option value="<?= e($option->code) ?>" <?= $option->code === $contentLanguage ? 'selected' : '' ?>><?= e($option->name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <form action="<?= APP_URL ?>/admin/contents/update/<?= e($key) ?>"
            method="POST"
            enctype="multipart/form-data"
            data-content-form
            class="flex flex-col gap-5">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="language_code" value="<?= e($contentLanguage) ?>">

            <?php if (!empty($schema['description'])): ?>
                <p class="m-0 text-sm text-paragraph"><?= e($schema['description']) ?></p>
            <?php endif; ?>

            <div class="flex items-center justify-between p-4 rounded-xl bg-surface/60 border border-border">
                <div>
                    <p class="m-0 text-sm font-semibold text-dark"><?= e($t('admin.visibility')) ?></p>
                    <p class="m-0 text-xs text-paragraph"><?= e($t('admin.visibility_hint')) ?></p>
                </div>
                <select name="is_visible" class="admin-input w-auto font-semibold">
                    <option value="1" <?= $sectionData['is_visible'] === 1 ? 'selected' : '' ?>><?= e($t('admin.visible')) ?></option>
                    <option value="0" <?= $sectionData['is_visible'] === 0 ? 'selected' : '' ?>><?= e($t('admin.hidden')) ?></option>
                </select>
            </div>

            <?php foreach ($schema['fields'] as $field): ?>
                <?php
                $fName = $field['name'];
                $fLabel = $field['label'];
                $fType = $field['type'];
                $fReq = !empty($field['required']);
                $isMeta = str_starts_with($fName, 'meta.');
                $metaPath = $isMeta ? substr($fName, 5) : '';
                ?>

                <?php if ($fType === 'text'): ?>
                    <?php
                    $val = $isMeta ? (string) $getNested($sectionData['meta'], $metaPath) : (string) $sectionData[$fName];
                    $inputName = $isMeta ? "meta_flat[{$metaPath}]" : $fName;
                    ?>
                    <div>
                        <label class="admin-label">
                            <?= e($fLabel) ?><?= $fReq ? ' <span class="text-red-500">*</span>' : '' ?>
                        </label>
                        <input type="text" name="<?= e($inputName) ?>" value="<?= e($val) ?>" <?= $fReq ? 'required' : '' ?> class="admin-input">
                    </div>

                <?php elseif ($fType === 'textarea'): ?>
                    <?php
                    $val = $isMeta ? (string) $getNested($sectionData['meta'], $metaPath) : (string) $sectionData[$fName];
                    $inputName = $isMeta ? "meta_flat[{$metaPath}]" : $fName;
                    ?>
                    <div>
                        <label class="admin-label">
                            <?= e($fLabel) ?><?= $fReq ? ' <span class="text-red-500">*</span>' : '' ?>
                        </label>
                        <textarea name="<?= e($inputName) ?>" rows="3" <?= $fReq ? 'required' : '' ?> class="admin-input"><?= e($val) ?></textarea>
                    </div>

                <?php elseif (in_array($fType, ['paragraphs', 'richtext'], true)): ?>
                    <div>
                        <label class="admin-label">
                            <?= e($fLabel) ?><?= $fReq ? ' <span class="text-red-500">*</span>' : '' ?>
                        </label>
                        <textarea name="paragraphs_text" rows="8" data-rich-text <?= $fReq ? 'required' : '' ?> class="admin-input"><?= e(implode("\n", $sectionData['paragraphs'])) ?></textarea>
                    </div>

                <?php elseif ($fType === 'image'): ?>
                    <?php
                    $pickerLabel = $fLabel;
                    $pickerFileName = 'image_file';
                    $pickerHiddenName = '';
                    $pickerValue = (string) $sectionData[$fName];
                    require VIEWS_PATH . '/admin/_components/image_picker.php';
                    ?>

                <?php elseif ($fType === 'list'): ?>
                    <?php
                    $listItems = $getNested($sectionData['meta'], $metaPath, []);
                    $renderMetaRow = function (int $rowIdx, array $row) use ($metaPath, $field, $t): void {
                    ?>
                        <fieldset class="border border-border rounded-xl p-4 bg-surface/40 flex flex-col gap-3" data-meta-row>
                            <legend class="px-2 text-xs font-bold uppercase text-secondary flex items-center gap-2">
                                <span data-row-label><?= e($t('admin.row', ['number' => $rowIdx + 1])) ?></span>
                                <button type="button" data-move-up title="<?= e($t('admin.move_up')) ?>" class="px-1.5 py-0.5 text-[11px] rounded bg-white border border-border text-dark cursor-pointer">↑</button>
                                <button type="button" data-move-down title="<?= e($t('admin.move_down')) ?>" class="px-1.5 py-0.5 text-[11px] rounded bg-white border border-border text-dark cursor-pointer">↓</button>
                                <button type="button" data-remove-row class="px-2 py-0.5 text-[11px] rounded bg-red-100 text-red-700 border-0 cursor-pointer"><?= e($t('admin.delete')) ?></button>
                            </legend>

                            <?php if (!empty($row['dynamicChildren'])): ?>
                                <input type="hidden" name="meta_list[<?= e($metaPath) ?>][<?= $rowIdx ?>][dynamicChildren]" value="<?= e($row['dynamicChildren']) ?>">
                            <?php endif; ?>

                            <?php foreach ($field['itemFields'] as $sub): ?>
                                <?php
                                $subKey = $sub['key'];
                                $subLabel = $sub['label'];
                                $subType = $sub['type'];
                                $subVal = $row[$subKey] ?? ($subType === 'boolean' ? true : ($subType === 'paragraphs' ? [] : ''));
                                $fieldName = "meta_list[{$metaPath}][{$rowIdx}][{$subKey}]";
                                ?>

                                <?php if ($subType === 'image'): ?>
                                    <?php
                                    $pickerLabel = $subLabel;
                                    $pickerFileName = "meta_list_files[{$metaPath}][{$rowIdx}][{$subKey}]";
                                    $pickerHiddenName = $fieldName;
                                    $pickerValue = (string) $subVal;
                                    $pickerCompact = true;
                                    require VIEWS_PATH . '/admin/_components/image_picker.php';
                                    ?>

                                <?php elseif ($subType === 'boolean'): ?>
                                    <div>
                                        <label class="admin-label text-xs"><?= e($subLabel) ?></label>
                                        <select name="<?= e($fieldName) ?>" class="admin-input w-auto">
                                            <option value="1" <?= !empty($subVal) ? 'selected' : '' ?>><?= e($t('admin.yes')) ?></option>
                                            <option value="0" <?= empty($subVal) ? 'selected' : '' ?>><?= e($t('admin.no')) ?></option>
                                        </select>
                                    </div>

                                <?php elseif (in_array($subType, ['paragraphs', 'richtext'], true)): ?>
                                    <div>
                                        <label class="admin-label text-xs"><?= e($subLabel) ?></label>
                                        <textarea name="<?= e($fieldName) ?>" rows="5" class="admin-input" <?= $subType === 'richtext' ? 'data-rich-text' : '' ?>><?= e(implode("\n", (array) $subVal)) ?></textarea>
                                    </div>

                                <?php elseif ($subType === 'textarea'): ?>
                                    <div>
                                        <label class="admin-label text-xs"><?= e($subLabel) ?></label>
                                        <textarea name="<?= e($fieldName) ?>" rows="2" class="admin-input"><?= e((string) $subVal) ?></textarea>
                                    </div>

                                <?php else: ?>
                                    <div>
                                        <label class="admin-label text-xs"><?= e($subLabel) ?></label>
                                        <input type="text" name="<?= e($fieldName) ?>" value="<?= e((string) $subVal) ?>" class="admin-input">
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php }; ?>
                    <div class="flex flex-col gap-3" data-meta-list data-list-key="<?= e($metaPath) ?>">
                        <p class="m-0 text-sm font-semibold text-dark"><?= e($fLabel) ?></p>

                        <?php foreach ($listItems as $rowIdx => $row): ?>
                            <?php $renderMetaRow($rowIdx, is_array($row) ? $row : []); ?>
                        <?php endforeach; ?>

                        <template data-meta-row-template>
                            <?php $renderMetaRow(0, []); ?>
                        </template>

                        <div>
                            <button type="button" data-add-row class="admin-btn-edit">
                                <?= e($t('admin.add_row')) ?>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php
            $submitLabel = $t('admin.save_changes');
            $cancelUrl = APP_URL . '/admin/contents';
            $cancelLabel = $t('admin.back');
            $trackUnsaved = true;
            require VIEWS_PATH . '/admin/_components/form_actions.php';
            ?>
        </form>
    </div>
</div>
