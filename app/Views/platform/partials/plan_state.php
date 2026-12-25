<?php
$state = \App\Services\Plans\PlanStatus::of($company)->state;
if ($state === 'active') {
    return;
}
?>
<span class="badge rounded-pill ah-tag ah-tag-<?= $state === 'read_only' ? 'danger' : 'warning' ?>"><?= esc(lang('Plan.state_' . $state)) ?></span>
