import { createServer } from 'node:http';
import { existsSync, realpathSync, statSync, watch } from 'node:fs';
import { readFile } from 'node:fs/promises';
import { once } from 'node:events';
import path from 'node:path';
import { spawn } from 'node:child_process';
import { setTimeout as pause } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';

const project = realpathSync(fileURLToPath(new URL('../', import.meta.url)));
const dist = path.join(project, 'dist');
const hasAssets = () => ['css/admin.css', 'js/admin.js'].every(name => existsSync(path.join(dist, name)));
const watching = process.argv.includes('--watch');
const reloadPath = '/__vanilla_reload';
const clients = new Set();
const publicFolders = new Set(['assets', 'dist', 'licenses', 'vendor']);
const publicFiles = new Set(['README.md', 'THIRD_PARTY_NOTICES.md']);
let revision = Date.now();
let building = false;
let queued = false;

const mime = {
    '.html': 'text/html; charset=utf-8', '.css': 'text/css; charset=utf-8', '.js': 'text/javascript; charset=utf-8',
    '.svg': 'image/svg+xml', '.png': 'image/png', '.webp': 'image/webp', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg',
    '.woff2': 'font/woff2', '.woff': 'font/woff', '.md': 'text/plain; charset=utf-8', '.map': 'application/json',
    '.json': 'application/json', '.geojson': 'application/geo+json'
};

function sendRevision(response) {
    response.write('event: build\ndata: ' + revision + '\n\n');
}

function reload() {
    revision++;
    for (const client of clients) sendRevision(client);
}

async function previewFile(file) {
    for (let attempt = 0; ; attempt++) {
        try {
            return await readFile(file);
        } catch (error) {
            if (error.code === 'ENOENT' && building && attempt === 0) {
                // The build trades two directories. Give the brief rename window time to finish.
                await pause(35);
                continue;
            }
            if (['ENOENT', 'ENOTDIR', 'EISDIR'].includes(error.code)) return null;
            throw error;
        }
    }
}

const server = createServer(async (request, response) => {
    let pathname;
    try {
        pathname = decodeURIComponent(new URL(request.url, 'http://localhost').pathname);
    } catch {
        response.writeHead(400).end('Bad request');
        return;
    }

    if (watching && pathname === reloadPath) {
        response.writeHead(200, { 'Content-Type': 'text/event-stream', 'Cache-Control': 'no-cache' });
        clients.add(response);
        response.on('close', () => clients.delete(response));
        sendRevision(response);
        return;
    }

    try {
        const pageRevision = revision;
        const file = path.resolve(project, '.' + (pathname === '/' ? '/index.html' : pathname));
        const extension = path.extname(file).toLowerCase();
        const [first, nested] = path.relative(project, file).split(path.sep);
        const allowed = file.startsWith(project + path.sep) &&
            (publicFolders.has(first) || (!nested && (extension === '.html' || publicFiles.has(first))));
        const bytes = allowed ? await previewFile(file) : null;
        const headers = { 'Cache-Control': 'no-store', 'Content-Type': mime[extension] || 'application/octet-stream' };
        if (!bytes) {
            const fallback = await previewFile(path.join(project, '404.html'));
            if (fallback) {
                response.writeHead(404, { ...headers, 'Content-Type': mime['.html'] })
                    .end(fallback.toString().replace('<head>', '<head><base href="/">'));
            } else {
                response.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' }).end('Not found');
            }
            return;
        }
        if (watching && extension === '.html') {
            const reload = '<script>new EventSource("' + reloadPath + '").addEventListener("build", event => {' +
                'if (event.data !== "' + pageRevision + '") location.reload();});</script>';
            response.writeHead(200, headers).end(bytes.toString().replace('</body>', reload + '</body>'));
            return;
        }
        response.writeHead(200, headers).end(bytes);
    } catch (error) {
        console.error('Unable to serve the preview:', error.message);
        response.writeHead(500).end('Unable to read the preview file.');
    }
});

async function rebuild() {
    if (building) {
        queued = true;
        return;
    }
    building = true;
    do {
        queued = false;
        try {
            const child = spawn(process.execPath, [path.join(project, 'tools/build.mjs')], {
                cwd: project, stdio: 'inherit', windowsHide: true
            });
            const [code] = await once(child, 'close');
            if (code !== 0) throw new Error('Build exited with code ' + code);
            reload();
        } catch (error) {
            console.error(error.message + (hasAssets() ? '. Serving the last successful build.' : '.'));
        }
    } while (queued);
    building = false;
}

async function listen(port) {
    const ready = once(server, 'listening');
    server.listen(port, '127.0.0.1');
    await ready;
}

const portSetting = process.env.VANILLA_PORT || process.env.AH_ADMIN_PORT;
const port = Number(portSetting || 4173);
if (!Number.isInteger(port) || port < 0 || port > 65535) {
    console.error('Set VANILLA_PORT to a port from 0 to 65535. Use 0 for an available port.');
    process.exit(1);
}
try {
    await listen(port);
} catch (error) {
    if (error.code !== 'EADDRINUSE') throw error;
    if (portSetting) {
        console.error('Port ' + port + ' is in use. Set VANILLA_PORT to an available port.');
        process.exit(1);
    }
    console.log('Port ' + port + ' is in use. Choosing an available port.');
    await listen(0);
}

if (watching) {
    let timer;
    let pendingBuild = false;
    const tailwind = existsSync(path.join(project, 'src/styles/tailwind.css'));
    function schedule(assetsChanged) {
        pendingBuild ||= assetsChanged;
        clearTimeout(timer);
        timer = setTimeout(() => {
            const shouldBuild = pendingBuild;
            pendingBuild = false;
            if (shouldBuild) void rebuild();
            else reload();
        }, 150);
    }
    const pages = watch(project, (_, filename) => {
        if (!filename || path.extname(filename) === '.html') schedule(tailwind);
    });
    pages.on('error', error => console.error('Unable to watch HTML pages: ' + error.message));
    for (const folder of ['src', 'assets/data', 'assets/images', 'tools']) {
        const directory = path.join(project, folder);
        if (!existsSync(directory)) continue;
        const watcher = watch(directory, { recursive: true }, (event, filename) => {
            const changed = filename?.replaceAll('\\', '/');
            if (folder === 'tools' && changed && !['build.mjs', 'bundle-assets.mjs'].includes(changed)) return;
            // Windows reports directory access metadata while the compilers read source files.
            if (event === 'change' && filename && statSync(path.join(directory, filename), { throwIfNoEntry: false })?.isDirectory()) return;
            schedule(folder !== 'assets/images' || !tailwind);
        });
        watcher.on('error', error => console.error('Unable to watch ' + folder + ': ' + error.message));
    }
}

if (watching || !hasAssets()) await rebuild();
if (!watching && !hasAssets()) {
    server.close();
    process.exitCode = 1;
} else {
    console.log('Vanilla ' + (watching ? 'development' : 'preview') + ': http://127.0.0.1:' + server.address().port);
}
