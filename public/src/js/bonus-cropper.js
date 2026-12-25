import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.min.css';
import sampleImage from '../../assets/images/distribution-hub.webp';
import { $, $$, handle } from './dom.js';

const root = $('[data-bonus-ui]');
const raster = /^image\/(png|jpeg|webp|gif)$/;

const transforms = {
    'zoom-in': cropper => cropper.zoom(.1),
    'zoom-out': cropper => cropper.zoom(-.1),
    rotate: cropper => cropper.rotate(90),
    left: cropper => cropper.move(-12,0),
    right: cropper => cropper.move(12,0),
    up: cropper => cropper.move(0,-12),
    down: cropper => cropper.move(0,12),
    reset: cropper => cropper.reset(),
    start: cropper => cropper.crop()
};

async function download(canvas) {
    const blob = await new Promise(resolve => canvas.toBlob(resolve,'image/png'));
    if (!blob) throw new Error('Could not export the crop.');
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'sample-crop.png';
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url),60000);
}

for (const demo of $$('[data-bonus-cropper]',root)) {
    const mode = demo.dataset.bonusCropper;
    const image = $('[data-bonus-crop-source]',demo);
    const preview = $('[data-bonus-crop-preview]',demo);
    const status = $('[data-bonus-crop-status]',demo);
    const file = $('[data-bonus-crop-file]',demo);
    let sourceUrl;
    let attempt = 0;
    if (location.protocol === 'file:') image.src = sampleImage;
    const cropper = new Cropper(image,{
        viewMode:1, responsive:true, autoCrop:mode !== 'manual',
        zoomable:mode !== 'no-zoom', movable:mode !== 'no-drag',
        dragMode:mode === 'no-drag' ? 'crop' : 'move',
        ...(mode === 'minimum' ? { minCropBoxWidth:80,minCropBoxHeight:80 } : {})
    });
    file?.addEventListener('change',async () => {
        const selected = file.files[0];
        if (!selected) return;
        const request = ++attempt;
        if (!raster.test(selected.type)) {
            status.textContent = 'Choose a PNG, JPEG, WebP or GIF image.';
            file.value = '';
            return;
        }
        const next = URL.createObjectURL(selected);
        const probe = new Image();
        probe.src = next;
        try {
            await probe.decode();
            if (request !== attempt) {
                URL.revokeObjectURL(next);
                return;
            }
            if (sourceUrl) URL.revokeObjectURL(sourceUrl);
            sourceUrl = next;
            cropper.replace(next);
            preview.hidden = true;
            preview.replaceChildren();
            status.textContent = 'Local image loaded.';
        } catch {
            URL.revokeObjectURL(next);
            if (request === attempt) status.textContent = 'Could not open that image.';
        }
        if (request === attempt) file.value = '';
    });
    $('[data-bonus-crop-ratio]',demo)?.addEventListener('change',event => {
        cropper.setAspectRatio(event.target.value ? Number(event.target.value) : NaN);
    });
    handle(demo,'click','[data-bonus-crop-action]',async button => {
        const action = button.dataset.bonusCropAction;
        if (transforms[action]) {
            transforms[action](cropper);
            return;
        }
        try {
            const selection = cropper.getData();
            if (!selection?.width || !selection.height) {
                status.textContent = 'Create a crop selection first.';
                return;
            }
            const canvas = cropper.getCroppedCanvas({maxWidth:1800,maxHeight:1800});
            if (!canvas) throw new Error('Could not render crop.');
            if (action === 'download') {
                await download(canvas);
                status.textContent = 'Crop download started.';
            } else {
                canvas.setAttribute('aria-label','Cropped image preview');
                canvas.setAttribute('role','img');
                preview.replaceChildren(canvas);
                preview.hidden = false;
                status.textContent = `Crop is ${canvas.width} × ${canvas.height} px.`;
            }
        } catch {
            status.textContent = 'Could not create the crop. Try selecting a local image.';
        }
    });
}
