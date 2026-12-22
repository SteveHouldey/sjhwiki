<?php $this->assign('title', 'Users'); ?>
<section class="card shadow-sm border-0">
    <div class="card-body">
    <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
        <div><h1>Users</h1><p>Manage application accounts.</p></div>
        <?= $this->Html->link('Add user', '/admin/users/add', ['class' => 'btn btn-primary']) ?>
    </div>
    <table class="table table-striped align-middle">
        <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Application administrator</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= h(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'Not set') ?></td>
                <td><?= h($user['username']) ?></td>
                <td><?= h($user['email'] ?? 'Not set') ?><?= $user['email'] && !$user['email_verified'] ? ' (unverified)' : '' ?></td>
                <td><?= $user['is_admin'] ? 'Yes' : 'No' ?></td>
                <td><?= $user['active'] ? 'Active' : 'Disabled' ?></td>
                <td><?= $this->Html->link('Edit', '/admin/users/' . $user['id']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
