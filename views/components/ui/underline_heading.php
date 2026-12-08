<?php
/**
 * Component tiêu đề có gạch chân 2 tông màu (xanh đậm bên trái + xám mảnh bên phải).
 * Biến truyền vào: $headingText (string), $dividerWidth (string, tùy chọn, mặc định 'w-36')
 */
$dividerWidth = $dividerWidth ?? 'w-36';
?>
<h3 class="m-0 pb-3 text-xl font-bold text-dark">
    <?= htmlspecialchars($headingText, ENT_QUOTES, 'UTF-8') ?>
</h3>
<div class="relative w-full border-b border-gray-200 mb-6">
    <span class="block <?= htmlspecialchars($dividerWidth, ENT_QUOTES, 'UTF-8') ?> bg-dark" style="height: 2px; margin-bottom: -1px;" aria-hidden="true"></span>
</div>
<?php unset($headingText, $dividerWidth); ?>
