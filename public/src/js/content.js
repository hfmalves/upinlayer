import { initMembership } from './membership.js';
import { $, $$, handle, lowered, read, write } from './dom.js';

export function initContent() {
    function filterQuestions() {
        const query = lowered($('[data-faq-search]').value);
        const topic = $('[data-faq-topic][aria-pressed="true"]').dataset.faqTopic;
        let matches = 0;
        for (const item of $$('[data-faq-item]')) {
            item.hidden =
                (topic !== 'All topics' && topic !== item.dataset.faqItem) ||
                !lowered(item.textContent).includes(query);
            if (!item.hidden) matches += 1;
        }
        $('[data-faq-empty]').hidden = matches > 0;
    }
    handle(document, 'input', '[data-faq-search]', filterQuestions);
    handle(document, 'click', '[data-faq-topic]', (button) => {
        $$('[data-faq-topic]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
        filterQuestions();
    });
    handle(document, 'click', '[data-billing]', (choice) => {
        const yearly = choice.dataset.billing === 'year';
        for (const button of $$('[data-billing]')) {
            button.classList.toggle('active', button === choice);
            button.setAttribute('aria-pressed', String(button === choice));
        }
        $$('[data-price-month]').forEach((element) => {
            element.textContent = yearly ? element.dataset.priceYear : element.dataset.priceMonth;
        });
        $$('[data-price-period]').forEach((element) => {
            element.textContent = yearly ? '/ year' : '/ month';
        });
        $$('[data-month-note]').forEach((element) => {
            element.textContent = yearly ? element.dataset.yearNote : element.dataset.monthNote;
        });
        $$('[data-plan-link]').forEach((link) => {
            link.href =
                'auth-register.html?plan=' + link.dataset.planLink + '&billing=' + (yearly ? 'year' : 'month');
        });
    });
    if (new URLSearchParams(location.search).get('billing') === 'year') $('[data-billing="year"]')?.click();
    if ($('[data-bookmark]')) initNews();
    initMembership();
}

function initNews() {
    const saved = new Set(read('saved-articles', []));
    let topic = 'Latest';
    function render() {
        for (const button of $$('[data-bookmark]')) {
            const selected = saved.has(button.dataset.bookmark);
            button.setAttribute('aria-pressed', String(selected));
            $('span', button).textContent = selected ? 'Saved' : 'Save';
            $('i', button).classList.toggle('bi-bookmark-fill', selected);
            $('i', button).classList.toggle('bi-bookmark', !selected);
        }
        const stories = $$('[data-story]');
        for (const story of stories) {
            story.hidden =
                topic === 'Saved'
                    ? !saved.has(story.dataset.story)
                    : topic !== 'Latest' && topic !== story.dataset.topic;
        }
        const empty = $('[data-news-empty]');
        if (empty) empty.hidden = stories.some((story) => !story.hidden);
    }
    handle(document, 'click', '[data-news-filter]', (choice) => {
        topic = choice.dataset.newsFilter;
        $$('[data-news-filter]').forEach((b) => b.setAttribute('aria-pressed', String(b === choice)));
        render();
    });
    handle(document, 'click', '[data-bookmark]', (button) => {
        const id = button.dataset.bookmark;
        if (saved.has(id)) saved.delete(id);
        else saved.add(id);
        write('saved-articles', [...saved]);
        render();
    });
    render();
}
