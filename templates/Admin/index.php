<?php
$this->assign('title', 'Dashboard');
$formatBytes = static function (int $bytes): string {
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $units = ['KB', 'MB', 'GB'];
    $unitCount = count($units);
    $value = $bytes / 1024;
    $unit = 0;
    while ($value >= 1024 && $unit < $unitCount - 1) {
        $value /= 1024;
        $unit++;
    }

    return number_format($value, $value >= 10 ? 1 : 2) . ' ' . $units[$unit];
};
$cards = [
    ['Wikis', $counts['sites'], 'bi-globe2', 'primary', '/', 'Manage'],
    ['Groups', $counts['groups'], 'bi-diagram-3-fill', 'info', null, null],
    ['Users', $counts['users'], 'bi-people-fill', 'warning', '/admin/users/add', 'New user'],
    ['Logins', $counts['logins'], 'bi-box-arrow-in-right', 'success', '/admin/users', 'Past 24h'],
    ['Pages', $counts['pages'], 'bi-folder-fill', 'warning', '/', 'Audit log'],
    ['Assets', $counts['assets'], 'bi-image-fill', 'danger', null, null],
    ['Asset size', $formatBytes($assetsBytes), 'bi-hdd-fill', 'primary', '/admin/sync', 'Storage'],
    ['Live notes', $counts['comments'], 'bi-lightning-charge-fill', 'success', null, null],
    ['Wiki version', h($wikiVersion), 'bi-layers-fill', 'info', '/admin/updates', 'Updates'],
    ['Queued sync', $queuedSync, 'bi-git', 'primary', '/admin/sync', 'View queue'],
    ['Instances', $counts['instances'], 'bi-share-fill', 'info', '/admin/settings', 'View'],
    ['Webhooks', $counts['webhooks'], 'bi-lightning-fill', 'warning', null, null],
];
?>
<div class="admin-dashboard">
    <header class="admin-dashboard-header">
        <div class="admin-dashboard-title-icon"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></div>
        <div>
            <h1>Dashboard</h1>
            <p>Wiki administration overview</p>
        </div>
        <div class="ms-auto d-flex gap-2">
            <?= $this->Html->link('<i class="bi bi-arrow-clockwise"></i>', '/admin', [
                'class' => 'btn btn-light btn-sm', 'escape' => false, 'aria-label' => 'Refresh dashboard',
            ]) ?>
            <button class="btn btn-light btn-sm" type="button" onclick="location.reload()" aria-label="Reload">
                <i class="bi bi-arrows-angle-expand"></i>
            </button>
        </div>
    </header>

    <section class="admin-metric-grid" aria-label="System metrics">
        <?php foreach ($cards as [$label, $value, $icon, $color, $url, $action]) : ?>
            <article class="admin-metric-card">
                <div class="admin-metric-body">
                    <div class="admin-metric-icon text-<?= $color ?>"><i class="bi <?= $icon ?>"></i></div>
                    <div>
                        <h2><?= h($label) ?></h2>
                        <strong><?= h((string)$value) ?></strong>
                    </div>
                </div>
                <div class="admin-metric-actions">
                    <?php if ($url) : ?>
                        <?= $this->Html->link('<i class="bi bi-box-arrow-up-right me-2"></i>' . h($action ?: 'Manage'), $url, [
                            'escape' => false,
                        ]) ?>
                    <?php else : ?>
                        <span class="text-body-secondary"><?= h($label) ?> total</span>
                    <?php endif ?>
                </div>
            </article>
        <?php endforeach ?>
    </section>

    <div class="row g-3 mt-1">
        <section class="col-xl-5">
            <div class="admin-panel h-100">
                <header><h2><i class="bi bi-key-fill me-2"></i>Recent accounts</h2></header>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentUsers as $user) : ?>
                        <div class="list-group-item d-flex align-items-center gap-3 py-3">
                            <span class="admin-avatar"><i class="bi bi-person"></i></span>
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate"><?= h($user['username']) ?></div>
                                <div class="small text-body-secondary text-truncate"><?= h($user['email'] ?: 'No email address') ?></div>
                            </div>
                            <span class="badge rounded-pill text-bg-<?= $user['active'] ? 'success' : 'secondary' ?> ms-auto">
                                <?= $user['active'] ? 'Active' : 'Disabled' ?>
                            </span>
                            <?= $this->Html->link('Edit', '/admin/users/' . $user['id'], [
                                'class' => 'btn btn-outline-primary btn-sm',
                            ]) ?>
                        </div>
                    <?php endforeach ?>
                    <?php if (!$recentUsers) : ?>
                        <p class="p-3 text-body-secondary mb-0">No users found.</p>
                    <?php endif ?>
                </div>
            </div>
        </section>
        <section class="col-xl-7">
            <div class="admin-panel h-100">
                <header><h2><i class="bi bi-journal-text me-2"></i>Recently edited</h2></header>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentEdits as $edit) : ?>
                        <?= $this->Html->link(
                            '<span class="admin-edit-icon"><i class="bi bi-pencil-square"></i></span>
                            <span class="flex-grow-1 min-w-0">
                                <span class="d-block fw-semibold text-truncate">' . h($edit['wiki_name']) . ' — ' .
                                    h($edit['title']) . '</span>
                                <span class="d-block small text-body-secondary">' .
                                    h(ucfirst((string)$edit['operation'])) . ' by ' .
                                    h($edit['username'] ?: 'System') . '</span>
                            </span>
                            <span class="small text-body-secondary text-end text-nowrap">' .
                                h(substr((string)$edit['created'], 0, 16)) . '<br>UTC</span>',
                            '/wikis/' . $edit['wiki_id'] . '/pages/' . $edit['page_id'],
                            ['escape' => false, 'class' => 'list-group-item list-group-item-action d-flex align-items-center gap-3 py-3'],
                        ) ?>
                    <?php endforeach ?>
                    <?php if (!$recentEdits) : ?>
                        <p class="p-3 text-body-secondary mb-0">No page revisions yet.</p>
                    <?php endif ?>
                </div>
            </div>
        </section>
    </div>
</div>
