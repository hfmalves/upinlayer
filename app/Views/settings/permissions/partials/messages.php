<?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $type): if ($message = session()->getFlashdata($key)): ?>
    <div class="alert alert-<?= $type ?>" role="<?= $key === 'error' ? 'alert' : 'status' ?>"><?= esc($message) ?></div>
<?php
endif;
endforeach
?>
