<?php
/**
 * Component Social Icon Button tái sử dụng ($social: title, icon, url).
 */
?>
<a href="<?= htmlspecialchars($social['url'], ENT_QUOTES, 'UTF-8') ?>"
    title="<?= htmlspecialchars($social['title'], ENT_QUOTES, 'UTF-8') ?>"
    aria-label="<?= htmlspecialchars($social['title'], ENT_QUOTES, 'UTF-8') ?>"
    target="_blank"
    rel="noopener noreferrer"
    class="w-10 h-10 rounded-[10px] bg-dark/30 hover:bg-dark/45 hover:-translate-y-0.5 inline-flex items-center justify-center no-underline transition">
    <img src="<?= htmlspecialchars($social['icon'], ENT_QUOTES, 'UTF-8') ?>"
        alt=""
        class="w-5 h-5 object-contain block"
        width="20" height="20" loading="lazy" aria-hidden="true">
</a>
<?php unset($social); ?>
