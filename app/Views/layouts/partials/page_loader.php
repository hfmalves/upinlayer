<div id="preloader" hidden>
    <div id="status" role="status">
        <span class="spinner-border text-primary" aria-hidden="true"></span>
        <span class="visually-hidden"><?= esc(lang('Common.loading')) ?></span>
    </div>
</div>
<script>
    (() => {
        const loader = document.getElementById('preloader');
        if (document.readyState !== 'loading') return;
        loader.hidden = false;
        document.addEventListener('DOMContentLoaded', () => { loader.hidden = true; }, { once: true });
    })();
</script>
