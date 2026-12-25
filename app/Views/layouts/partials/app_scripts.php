<script src="<?= base_url('vendor/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/base/js/notifications-state.js') ?>?v=1"></script>
<script src="<?= base_url('dist/js/admin.js') ?>"></script>
<script type="application/json" id="shell-config"><?= json_encode(['light'=>lang('Shell.use_light_mode'),'dark'=>lang('Shell.use_dark_mode'),'enter'=>lang('Shell.enter_fullscreen'),'exit'=>lang('Shell.exit_fullscreen'),'language'=>lang('Common.language'),'empty'=>lang('Shell.no_notifications'),'notifications'=>lang('Shell.notifications'),'unread'=>lang('Notifications.unread_total', ['{0}']),'allRead'=>lang('Notifications.all_read'),'markRead'=>lang('Notifications.mark_read'),'markUnread'=>lang('Notifications.mark_unread'),'notificationsUrl'=>site_url('notifications')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= base_url('assets/base/js/app-shell.js') ?>?v=9"></script>
<script src="<?= base_url('assets/base/js/notifications.js') ?>?v=1"></script>
<script src="<?= base_url('assets/base/js/search.js') ?>?v=1"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
<script src="<?= base_url('assets/base/js/auth-form.js') ?>?v=2"></script>
<script src="<?= base_url('assets/base/js/field-errors.js') ?>?v=1"></script>
<?= $this->include('layouts/partials/flash_toasts') ?>
<script src="<?= base_url('assets/base/js/flash.js') ?>?v=1"></script>
