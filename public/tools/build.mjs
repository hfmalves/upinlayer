import * as fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { compileAsync } from 'sass';
import { browserStyles, buildAssetDist, bundleScripts } from './bundle-assets.mjs';

const project = fs.realpathSync(fileURLToPath(new URL('../', import.meta.url)));
const scripts = [
    'admin', 'front', 'calendar', 'datatables', 'bonus-ui', 'bonus-media', 'bonus-cropper', 'preferences',
    'heatmap', 'leaflet-examples', 'form-enhancements', 'input-masks', 'date-time-picker', 'rich-text-editor',
    'card-actions',
];

async function compileStyles(output) {
    for (const name of ['admin', 'front']) {
        const source = path.join(project, `src/styles/${name}.scss`);
        const { css } = await compileAsync(source, { style: 'expanded', silenceDeprecations: ['import'] });
        fs.writeFileSync(path.join(output, `css/${name}.css`), browserStyles(css) + '\n');
    }
}

export async function buildAssets() {
    await buildAssetDist(project, [compileStyles, output => bundleScripts(project, output, scripts)]);
}

if (process.argv[1] && fs.realpathSync(process.argv[1]) === fileURLToPath(import.meta.url)) {
    await buildAssets();
}
