<?php
$this->assign('title', 'Wiki settings');
$visibility = $this->request->getData('is_public', (string)(int)$wiki['is_public']);
if (!in_array($visibility, ['0', '1'], true)) {
    $visibility = (string)(int)$wiki['is_public'];
}
?>
<section class="card shadow-sm col-12 col-md-8 col-lg-6 mx-auto">
    <div class="card-body">
    <h1 class="card-title">Wiki settings</h1>
    <p>The Git repository includes this wiki even when it is private.</p>
    <?= $this->Form->create(null) ?>
    <?= $this->Form->control('name', ['required' => true, 'value' => $this->request->getData('name', $wiki['name'])]) ?>
    <?= $this->Form->control('is_public', [
        'type' => 'select',
        'label' => 'Wiki visibility',
        'options' => ['0' => 'Private', '1' => 'Public'],
        'value' => $visibility,
    ]) ?>
    <p class="form-text">Public wikis can be read by anyone. Private wikis are available to administrators and users with a role granting read access.</p>
    <?= $this->Form->button('Save settings') ?>
    <?= $this->Form->end() ?>
    </div>
</section>
