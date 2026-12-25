<?php
/** Messages of a redirect, shown in toasts by flash.js. */
$messages = [];
foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger', 'errors' => 'danger'] as $key => $type) {
    foreach ((array) (session()->getFlashdata($key) ?? []) as $message) {
        $messages[] = ['message' => (string) $message, 'type' => $type];
    }
}
?>
<script type="application/json" id="flash-toasts"><?= json_encode($messages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
