<?php
$key = $section['section_key'];
$paragraphs = json_decode((string) ($section['paragraphs'] ?? '[]'), true) ?: [];
$buttonPretty = json_encode(json_decode((string) ($section['button'] ?? '[]'), true) ?: [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$metaPretty = json_encode(json_decode((string) ($section['meta'] ?? '{}'), true) ?: [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="max-w-4xl bg-white rounded-xl border border-border p-6">
    <form action="<?= APP_URL ?>/admin/contents/update/<?= e($key) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Title</label>
                <input type="text" name="title" value="<?= e($section['title']) ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
            </div>

            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Subtitle</label>
                <input type="text" name="subtitle" value="<?= e($section['subtitle']) ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Các đoạn văn (Paragraphs — mỗi dòng 1 đoạn)</label>
            <textarea name="paragraphs_text" rows="4"
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e(implode("\n", $paragraphs)) ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Trích dẫn (Quote)</label>
            <textarea name="quote" rows="2"
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e($section['quote']) ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Ảnh đại diện</label>
            <input type="file" name="image_file" accept="image/*" class="text-sm">
            <input type="text" name="image" value="<?= e($section['image']) ?>" placeholder="VD: assets/images/banner.png"
                class="mt-2 w-full px-4 py-2 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Button (JSON)</label>
            <textarea name="button_json" rows="3"
                class="w-full px-4 py-2.5 text-xs font-mono border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e($buttonPretty) ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Dữ liệu mở rộng (Meta JSON)</label>
            <textarea name="meta_json" rows="12"
                class="w-full px-4 py-2.5 text-xs font-mono border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e($metaPretty) ?></textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-secondary text-white text-sm font-bold border-0 cursor-pointer">
                Lưu thay đổi
            </button>
            <a href="<?= APP_URL ?>/admin/contents" class="px-5 py-2.5 rounded-lg bg-surface text-dark text-sm font-semibold no-underline">Quay lại</a>
        </div>
    </form>
</div>
