<?php
$year = $year ?? '2026';
?>
<div class="flex items-center justify-center gap-6 sm:gap-10 py-4 text-white">
    <button type="button"
        data-timeline-prev
        aria-label="Năm trước"
        class="group inline-flex items-center cursor-pointer bg-transparent border-0 p-2 text-white transition-opacity hover:opacity-75">
        <span class="inline-block w-2.5 h-2.5 border-l-2 border-b-2 border-white rotate-45 -mr-1.5"></span>
        <span class="inline-block w-16 sm:w-24 h-[1.5px] bg-white"></span>
    </button>

    <span data-timeline-year class="font-bold tracking-wider leading-none text-white text-[clamp(32px,5vw,56px)]">
        <?= htmlspecialchars((string) $year, ENT_QUOTES, 'UTF-8') ?>
    </span>

    <button type="button"
        data-timeline-next
        aria-label="Năm tiếp theo"
        class="group inline-flex items-center cursor-pointer bg-transparent border-0 p-2 text-white transition-opacity hover:opacity-75">
        <span class="inline-block w-16 sm:w-24 h-[1.5px] bg-white"></span>
        <span class="inline-block w-2.5 h-2.5 border-r-2 border-t-2 border-white rotate-45 -ml-1.5"></span>
    </button>
</div>
<?php unset($year); ?>
