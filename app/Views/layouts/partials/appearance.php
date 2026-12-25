<?php
/** Loads the theme appearance with the colours of Config\Brand. People keep their own choice until the brand changes. */
$brand = brand();
$appearance = ['layout' => 'vertical', 'palette' => $brand->palette, 'accent' => $brand->accent, 'primary' => $brand->primary, 'finish' => $brand->finish];
?>
<script id="brand-appearance" type="application/json"><?= json_encode($appearance, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script>try { (() => { const brand = document.getElementById('brand-appearance').textContent, key = 'ah-admin:appearance'; if (localStorage.getItem('ah-admin:brand') === brand) return; localStorage.setItem(key, JSON.stringify({...JSON.parse(localStorage.getItem(key) || '{}'), ...JSON.parse(brand)})); localStorage.setItem('ah-admin:brand', brand); })(); } catch (_) {}</script>
<script src="<?= base_url('dist/js/preferences.js') ?>"></script>
<script>(() => { const reset = window.ahAppearance.reset, brand = JSON.parse(document.getElementById('brand-appearance').textContent); window.ahAppearance.reset = () => { reset(); Object.entries(brand).forEach(([key, value]) => window.ahAppearance.set(key, value)); }; })();</script>
