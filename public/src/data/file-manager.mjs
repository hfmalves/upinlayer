import { brandName } from '../brand.mjs';

export const fileRoot = 'root';

export const fileKinds = {
    folder: { label: 'Folders', icon: 'folder-fill' },
    image: { label: 'Images', icon: 'file-earmark-image' },
    document: { label: 'Documents', icon: 'file-earmark-text' },
    sheet: { label: 'Spreadsheets', icon: 'file-earmark-spreadsheet' },
    pdf: { label: 'PDFs', icon: 'file-earmark-pdf' },
    archive: { label: 'Archives', icon: 'file-earmark-zip' },
    media: { label: 'Audio & video', icon: 'file-earmark-play' },
    other: { label: 'Other files', icon: 'file-earmark' }
};

export function extension(name) {
    const dot = name.lastIndexOf('.');
    return dot > 0 ? name.slice(dot + 1).toLowerCase() : '';
}
export const fileKey = name => name.normalize('NFC').toLowerCase();

export function fileKind({ name, type = '' }) {
    const ext = extension(name);
    if (type.startsWith('image/') || /^(png|jpe?g|webp|gif|avif|svg|bmp|heic|tiff?)$/.test(ext)) return 'image';
    if (type === 'application/pdf' || ext === 'pdf') return 'pdf';
    if (/^(csv|tsv|xls[xmb]?|ods)$/.test(ext) || /spreadsheet|excel|^text\/csv$/.test(type)) return 'sheet';
    if (/^(zip|7z|tar|gz|rar|bz2|xz)$/.test(ext)) return 'archive';
    if (/^(audio|video)\//.test(type) || /^(mp[34]|wav|m4a|m4v|webm|mov|aac|ogg|flac|avi)$/.test(ext)) return 'media';
    if (/^(txt|md|docx?|rtf|odt|pptx?)$/.test(ext) || /wordprocessing|^text\/plain$/.test(type)) return 'document';
    return 'other';
}

const units = ['B', 'KB', 'MB', 'GB', 'TB'];
const number = new Intl.NumberFormat('en-US', { maximumFractionDigits: 1 });

export function fileSize(bytes) {
    let unit = 0;
    while (bytes >= 1000 && unit < units.length - 1) {
        bytes /= 1000;
        unit++;
    }
    return `${number.format(bytes)} ${units[unit]}`;
}

const fixtureDate = Date.UTC(2026, 9, 16, 12);
const folder = (id, name, parent = fileRoot) => ({ id, parent, name, kind: 'folder', size: 0, modified: fixtureDate });
const text = (id, name, content, type = 'text/plain', parent = fileRoot) => ({
    id, parent, name, type, content, kind: fileKind({ name, type }),
    size: new TextEncoder().encode(content).length, modified: fixtureDate
});
const image = (id, name, size, parent = fileRoot) => ({
    id, parent, name, size, asset: `assets/images/${name}`, type: 'image/webp', kind: 'image', modified: fixtureDate
});

export const demoFiles = [
    folder('projects', 'Projects'),
    folder('brand', 'Brand assets'),
    folder('reports', 'Reports'),
    folder('templates', 'Templates'),
    folder('handoff', 'Handoff', 'projects'),
    text('readme', 'Workspace guide.txt', 'Workspace guide\n\nProjects contains briefs and handoff notes. Keep reusable references in Templates and export snapshots to Reports.\n'),
    text('tasks', 'Launch checklist.md', '# Launch checklist\n\n- [x] Review the workspace navigation\n- [ ] Confirm sample records\n- [ ] Send the handoff notes\n', 'text/markdown'),
    text('orders', 'Orders overview.csv', 'Order,Channel,Status,Total (USD)\n7201,Online,Paid,84.50\n7202,In store,Paid,51.25\n7203,Online,Pending,29.00\n', 'text/csv'),
    text('settings', 'Workspace settings.json', JSON.stringify({ workspace: brandName, locale: 'en-US', currency: 'USD' }, null, 2) + '\n', 'application/json'),
    image('commerce', 'workspace-commerce.webp', 34100),
    image('analytics', 'analytics-report-art.webp', 21118),
    image('kanban', 'workspace-kanban.webp', 64008),
    text('brief', 'Homepage brief.md', '# Homepage brief\n\nGive each team a direct link to its dashboard, tasks, and recent reports.\n', 'text/markdown', 'projects'),
    text('handoff-notes', 'Handoff notes.txt', 'Check the responsive layout before sharing the preview.\n', 'text/plain', 'handoff'),
    image('cover', 'distribution-hub.webp', 176458, 'brand'),
    text('summary', 'Weekly summary.csv', 'Metric,Value\nOrders,42\nReturns,2\n', 'text/csv', 'reports'),
    text('outline', 'Project outline.md', '# Project outline\n\n## Goal\n\n## Deliverables\n\n## Review\n', 'text/markdown', 'templates')
].map(entry => ({ ...entry, key: fileKey(entry.name) }));
