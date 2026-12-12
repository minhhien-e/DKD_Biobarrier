<?php
/** @var News|null $news */
$isEdit = $news !== null;
$translationBaseUrl = APP_URL . '/admin/news';
$action = $isEdit ? APP_URL . '/admin/news/update/' . (int) $news->id : APP_URL . '/admin/news/store';
$publishedDate = $isEdit ? ($news->getPublishedDate() ?? '') : date('Y-m-d');
?>
<div class="w-full admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4"
        data-slug-check="<?= e(APP_URL . '/admin/news/check-slug') ?>" data-slug-source="title"
        data-slug-entity-id="<?= e($news?->id ?? '') ?>">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <?php require VIEWS_PATH . '/admin/_components/translation_fields.php'; ?>

        <div>
            <label class="admin-label"><?= e($t('admin.article_title')) ?></label>
            <input type="text" name="title" required maxlength="500" value="<?= e($isEdit ? $news->title : '') ?>" class="admin-input">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="admin-label" for="news-slug"><?= e($t('admin.slug_auto')) ?></label>
                <input type="text" id="news-slug" name="slug" maxlength="255"
                    value="<?= e($news?->slug ?? '') ?>" class="admin-input" aria-describedby="news-slug-message">
                <p id="news-slug-message" class="admin-field-error" data-slug-message aria-live="polite" hidden></p>
            </div>

            <div>
                <label class="admin-label" for="news-published-at"><?= e($t('admin.published_date')) ?></label>
                <input type="date" id="news-published-at" name="published_at" value="<?= e($publishedDate) ?>" class="admin-input">
            </div>

            <div>
                <label class="admin-label"><?= e($t('admin.location')) ?></label>
                <input type="text" name="location" placeholder="<?= e($t('admin.location_example')) ?>" value="<?= e($isEdit ? $news->location : '') ?>" class="admin-input">
            </div>
        </div>

        <div>
            <label for="news-category" class="admin-label"><?= e($t('admin.news_categories')) ?></label>
            <select id="news-category" name="category_id" class="admin-input">
                <option value=""><?= e($t('admin.no_category')) ?></option>
                <?php
                $selectedCategoryId = $news?->categoryId;
                require VIEWS_PATH . '/admin/_components/category_options.php';
                ?>
            </select>
        </div>

        <div>
            <label class="admin-label"><?= e($t('admin.short_description')) ?></label>
                <textarea name="description" rows="3" class="admin-input"><?= e($isEdit ? $news->description : '') ?></textarea>
        </div>

        <div>
            <label class="admin-label"><?= e($t('admin.article_body')) ?></label>
            <textarea name="content" rows="6" data-rich-text class="admin-input"><?= e($isEdit ? $news->content : '') ?></textarea>
        </div>

        <?php
        $pickerLabel = $t('admin.cover_image');
        $pickerFileName = 'image_file';
        $pickerHiddenName = 'image';
        $pickerValue = $isEdit ? $news->image : '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <?php
        $submitLabel = $isEdit ? $t('admin.update') : $t('admin.save_article');
        $cancelUrl = APP_URL . '/admin/news';
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
<?php if ($isEdit):
    $schemaAction = APP_URL . '/admin/seo-schema/entity/news/' . $news->id;
    $metadataAction = APP_URL . '/admin/seo-schema/entity/news/' . $news->id . '/metadata';
    require VIEWS_PATH . '/admin/_components/seo.php';
endif; ?>
