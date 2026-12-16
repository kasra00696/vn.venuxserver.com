<?php

[$label, $tone] = match ($ticketStatus) {
    'answered' => ['پاسخ کارشناس', 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20'],
    'open' => ['در انتظار پاسخ', 'bg-blue-500/10 text-blue-600 border-blue-500/20'],
    'customer_reply' => ['پاسخ مشتری', 'bg-purple-500/10 text-purple-600 border-purple-500/20'],
    default => ['بسته شده', 'bg-slate-500/10 text-slate-500 border-slate-500/20'],
};
?>
<span class="<?= $ticketBadgeSize ?> vn-badge font-bold border <?= $tone ?>"><?= $label ?></span>
