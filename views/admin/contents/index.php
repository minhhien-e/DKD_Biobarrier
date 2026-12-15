<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <form method="GET" class="flex items-center gap-2">
        <label class="admin-label m-0" for="content-language"><?= e($t('translation.language')) ?></label>
        <select id="content-language" name="language_code" class="admin-input w-auto" onchange="this.form.submit()">
            <?php foreach ($languages as $option): ?>
                <option value="<?= e($option->code) ?>" <?= $option->code === $contentLanguage ? 'selected' : '' ?>><?= e($option->name) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <p class="m-0 text-sm text-paragraph">
        <?= e($t('admin.total')) ?> <strong class="text-dark"><?= count($sections) ?></strong> <?= e($t('admin.content_unit')) ?>
    </p>

    <?php require VIEWS_PATH . '/admin/_components/search.php'; ?>
</div>
<?php if ($searchTerm !== '' && $sections === []): ?>
    <p class="mb-3 text-sm text-paragraph"><?= e($t('admin.no_results', ['query' => $searchTerm])) ?></p>
<?php endif; ?>

<div class="admin-card overflow-x-auto">
    <table class="admin-table">
        <thead>
            <tr>
                <th><?= e($t('admin.section_name')) ?></th>
                <th><?= e($t('admin.status')) ?></th>
                <th><?= e($t('admin.updated_at')) ?></th>
                <th class="text-right"><?= e($t('admin.actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php $currentPageKey = null; ?>
            <?php foreach ($sections as $sec): ?>
                <?php
                $key = $sec['section_key'];
                $schema = $schemas[$key];
                $pageKey = (string) ($sec['page_key'] ?? ($schema['pageKey'] ?? '')); 
                $pageKey = $pageKey === '/' ? 'home' : $pageKey;
                $label = $schema['label'];
                $previewUrl = APP_URL . $schema['previewUrl'];
                $isVisible = (int) $sec['is_visible'] === 1;
                ?>
                <?php if ($pageKey !== $currentPageKey): $currentPageKey = $pageKey; $groupId = 'content-group-' . md5($pageKey); ?>
                    <tr class="bg-surface/70"><th colspan="4" class="text-left text-secondary uppercase tracking-wide">
                        <button type="button" class="inline-flex items-center gap-2 text-secondary uppercase tracking-wide cursor-pointer bg-transparent border-0 p-0" data-content-group-toggle="<?= e($groupId) ?>" aria-expanded="true">
                            <span aria-hidden="true">−</span><?= e($pageLabels[$pageKey] ?? ($pageKey === 'home' ? 'Trang chủ' : $pageKey)) ?>
                        </button>
                    </th></tr>
                <?php endif; ?>
                <tr data-content-group="<?= e($groupId) ?>">
                    <td class="font-semibold text-dark"><?= e($label) ?></td>
                    <td class="whitespace-nowrap">
                        <form action="<?= APP_URL ?>/admin/contents/toggle/<?= e($key) ?>" method="POST" class="inline">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <button type="submit"
                                title="<?= e($t('admin.toggle_visibility')) ?>"
                                aria-label="<?= e($t('admin.toggle_visibility')) ?>"
                                role="switch"
                                aria-checked="<?= $isVisible ? 'true' : 'false' ?>"
                                class="admin-switch <?= $isVisible ? 'is-on' : 'is-off' ?>">
                                <span class="admin-switch-track" aria-hidden="true"><span class="admin-switch-thumb"></span></span>
                                <span class="admin-switch-label"><?= $isVisible ? $t('admin.visible') : $t('admin.hidden') ?></span>
                            </button>
                        </form>
                    </td>
                    <td class="text-paragraph whitespace-nowrap"><?= e($sec['updated_at']) ?></td>
                    <td class="text-right whitespace-nowrap">
                        <a href="<?= e($previewUrl) ?>" target="_blank" class="admin-btn-ghost text-xs px-3 py-1.5 mr-2 no-underline">
                            <?= e($t('admin.preview_link')) ?>
                        </a>
                        <a href="<?= APP_URL ?>/admin/contents/edit/<?= e($key) ?>" class="admin-btn-primary text-xs px-3.5 py-1.5 no-underline">
                            <?= e($t('admin.edit_content')) ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<script>
document.querySelectorAll('[data-content-group-toggle]').forEach(function (toggle) {
    toggle.addEventListener('click', function () {
        const group = this.dataset.contentGroupToggle;
        const collapsed = this.getAttribute('aria-expanded') === 'true';
        this.setAttribute('aria-expanded', String(!collapsed));
        this.querySelector('span').textContent = collapsed ? '+' : '−';
        document.querySelectorAll('[data-content-group="' + group + '"]').forEach(function (row) {
            row.hidden = collapsed;
        });
    });
});
</script>
