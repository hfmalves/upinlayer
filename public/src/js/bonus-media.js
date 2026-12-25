import { Dropzone } from 'dropzone';
import Swiper from 'swiper';
import { A11y, Autoplay, EffectCoverflow, Mousewheel, Navigation } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/effect-coverflow';
import { $, $$, handle } from './dom.js';

const root = $('[data-bonus-ui]');
const quiet = matchMedia('(prefers-reduced-motion: reduce)').matches;
const raster = /^image\/(png|jpeg|webp|gif)$/;
const sizeFormat = new Intl.NumberFormat('en-US', { maximumFractionDigits:1 });

function showFileSize(bytes) {
    return bytes >= 1000000 ? sizeFormat.format(bytes / 1000000) + ' MB' : sizeFormat.format(bytes / 1000) + ' KB';
}

for (const area of $$('[data-bonus-drop]',root)) {
    const list = $('[data-bonus-drop-list]',area);
    const status = $('[data-bonus-drop-status]',area);
    const entries = new Map();
    const labels = () => {
        const count = entries.size;
        status.textContent = `${count} ${count === 1 ? 'file' : 'files'} selected.`;
    };
    const drop = new Dropzone(area,{
        url:location.href,
        clickable:$('[data-bonus-file-picker]',area),
        autoQueue:false,
        autoProcessQueue:false,
        disablePreviews:true,
        maxFiles:Number(area.dataset.limit),
        maxFilesize:5,
        acceptedFiles:area.hasAttribute('data-images-only') ? 'image/png,image/jpeg,image/webp,image/gif' : null,
        dictFileTooBig:'Choose files that are 5 MB or smaller.',
        dictInvalidFileType:'Choose a PNG, JPEG, WebP or GIF image.',
        dictMaxFilesExceeded:'The file limit has been reached. Remove a file to add another.'
    });
    drop.on('addedfile',file => queueMicrotask(() => {
        if (!file.accepted || !drop.files.includes(file)) return;
        const row = document.createElement('li');
        const info = document.createElement('span');
        const filename = document.createElement('strong');
        const size = document.createElement('small');
        const remove = document.createElement('button');
        filename.textContent = file.name;
        size.textContent = showFileSize(file.size);
        info.append(filename,size);
        remove.className = 'btn btn-outline-secondary btn-sm';
        remove.type = 'button';
        remove.textContent = 'Remove';
        remove.setAttribute('aria-label', `Remove ${file.name}`);
        remove.addEventListener('click', () => {
            drop.removeFile(file);
            $('[data-bonus-file-picker]',area).focus();
        });
        let url;
        if (area.hasAttribute('data-thumbnails') && raster.test(file.type)) {
            const image = new Image(44,44);
            image.alt = '';
            url = URL.createObjectURL(file);
            image.src = url;
            row.append(image);
        }
        row.append(info,remove);
        list.append(row);
        entries.set(file,{ row,url });
        labels();
    }));
    drop.on('removedfile',file => {
        const entry = entries.get(file);
        if (!entry) return;
        if (entry.url) URL.revokeObjectURL(entry.url);
        entry.row.remove();
        entries.delete(file);
        labels();
    });
    drop.on('error',(file,message) => {
        drop.removeFile(file);
        status.textContent = message;
    });
}

const carouselTimers = new WeakMap();
for (const node of $$('.ah-bonus-carousel',root)) {
    new window.bootstrap.Carousel(node,{interval:node.id === 'bonus-car-interval' ? 2600 : false});
}
handle(root,'click','[data-bonus-carousel-cycle]',button => {
    const node = $(button.dataset.bonusCarouselCycle,root);
    const carousel = window.bootstrap.Carousel.getInstance(node);
    clearTimeout(carouselTimers.get(node));
    if (quiet) {
        carousel.next();
        return;
    }
    carousel.cycle();
    carouselTimers.set(node,setTimeout(() => carousel.pause(),8500));
});

for (const node of $$('[data-bonus-swiper]',root).reverse()) {
    const mode = node.dataset.bonusSwiper;
    const options = {};
    if (mode === 'wheel') options.mousewheel = { forceToAxis:false, releaseOnEdges:true };
    if (mode === 'coverflow' && !quiet) Object.assign(options,{
        effect:'coverflow', slidesPerView:1.64, centeredSlides:true, initialSlide:1,
        coverflowEffect:{ rotate:25, stretch:0, depth:118, modifier:1, slideShadows:false }
    });
    if (mode === 'auto') options.autoplay = { enabled:false, delay:1900, disableOnInteraction:true, stopOnLastSlide:true };
    const control = node.parentElement;
    new Swiper(node,{
        modules:[A11y, Autoplay, EffectCoverflow, Mousewheel, Navigation],
        direction:mode === 'vertical' ? 'vertical' : 'horizontal',
        nested:node.closest('.swiper-slide') !== null,
        speed:quiet ? 0 : 280,
        navigation:{ prevEl:$(':scope > .ah-actions [data-bonus-swiper-prev]',control), nextEl:$(':scope > .ah-actions [data-bonus-swiper-next]',control) },
        ...options
    });
}
handle(root,'click','[data-bonus-swiper-cycle]',button => {
    const instance = $(':scope > .swiper',button.closest('[data-bonus-swiper-demo]')).swiper;
    if (instance.isEnd) instance.slideTo(0,0);
    if (quiet) instance.slideNext();
    else instance.autoplay.start();
});
