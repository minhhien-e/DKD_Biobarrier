<?php
/**
 * Reusable Admin Image Picker Component
 * Params:
 * - $pickerLabel (string)
 * - $pickerFileName (string) e.g. 'image_file' or 'avatar_file'
 * - $pickerHiddenName (string) e.g. 'image' or 'avatar'
 * - $pickerValue (string) current image path
 * - $pickerCompact (bool, optional)
 */
$pickerCompact = $pickerCompact ?? false;
$previewBoxClass = $pickerCompact ? 'w-16 h-16' : 'w-32 h-24';
$trimmedVal = trim($pickerValue);
$previewSrc = ($trimmedVal === '' || str_starts_with($trimmedVal, 'http://') || str_starts_with($trimmedVal, 'https://') || str_starts_with($trimmedVal, '/'))
    ? $trimmedVal
    : APP_URL . '/' . $trimmedVal;
$hasImage = $previewSrc !== '';
?>
<div data-image-field>
    <label class="admin-label"><?= e($pickerLabel) ?></label>
    <div class="flex flex-wrap items-center gap-4 p-3 rounded-lg border border-slate-200 bg-slate-50/70">
        <div class="<?= $previewBoxClass ?> rounded-lg border border-slate-200 bg-white overflow-hidden flex items-center justify-center shrink-0">
            <img src="<?= e($previewSrc) ?>"
                 alt="Xem trước"
                 data-image-preview
                 class="w-full h-full object-contain <?= $hasImage ? '' : 'hidden' ?>">
            <span data-image-placeholder class="text-xs text-slate-400 text-center px-1 <?= $hasImage ? 'hidden' : '' ?>">Chưa có ảnh</span>
        </div>

        <div class="flex-1 min-w-[200px] space-y-1.5">
            <?php if ($pickerHiddenName !== ''): ?>
                <input type="hidden" name="<?= e($pickerHiddenName) ?>" value="<?= e($pickerValue) ?>" data-image-hidden>
            <?php endif; ?>
            <label class="admin-btn-ghost text-xs px-3 py-1.5">
                Chọn ảnh mới từ máy tính
                <input type="file"
                       name="<?= e($pickerFileName) ?>"
                       accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml"
                       data-image-input
                       class="hidden">
            </label>
            <p class="text-xs text-slate-500 m-0">Hỗ trợ JPG, PNG, WebP, GIF, SVG (tối đa 5MB). Bỏ trống để giữ ảnh hiện tại.</p>
            <p data-image-error class="text-xs text-red-600 font-medium hidden m-0"></p>
        </div>
    </div>
</div>
<?php unset($pickerCompact); ?>
