/* Filters the topics of the manual, without minding accents. */
(() => {
    // The fonts and the menu change the height of the page while it opens, so it goes to the topic again at the end.
    const go = () => document.getElementById(location.hash.slice(1))?.scrollIntoView({ behavior: 'instant' });
    window.addEventListener('load', () => setTimeout(go, 50));
    window.addEventListener('hashchange', go);
    const plain = text => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
    const topics = [...document.querySelectorAll('.help-topic')].map(topic => ({
        topic,
        link: document.querySelector(`[data-help-link="${topic.id}"]`),
        text: plain(topic.textContent),
    }));
    document.querySelector('[data-help-search]').addEventListener('input', event => {
        const words = plain(event.target.value).split(/\s+/).filter(Boolean);
        let found = 0;
        for (const { topic, link, text } of topics) {
            const hidden = !words.every(word => text.includes(word));
            topic.hidden = link.hidden = hidden;
            found += hidden ? 0 : 1;
        }
        document.querySelectorAll('[data-help-group]').forEach(group => {
            group.hidden = !group.querySelector('.help-topic:not([hidden]), [data-help-link]:not([hidden])');
        });
        document.querySelector('[data-help-empty]').hidden = found > 0;
    });
})();
