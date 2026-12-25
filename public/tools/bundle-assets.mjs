import * as fs from 'node:fs';
import path from 'node:path';
import { setTimeout as pause } from 'node:timers/promises';
import { build, transform } from 'esbuild';

export function browserStyles(css) {
    return css.replaceAll(/url\((['"]?)\.\.\/images\//g, 'url($1../../assets/images/');
}

export async function bundleScripts(project, output, entries) {
    const { outputFiles } = await build({
        absWorkingDir: project,
        entryPoints: entries.map(name => `src/js/${name}.js`),
        outdir: path.join(output, 'js'),
        bundle: true,
        platform: 'browser',
        format: 'iife',
        target: ['es2022'],
        loader: { '.webp': 'dataurl', '.geojson': 'json' },
        legalComments: 'inline',
        logLevel: 'warning',
        write: false,
    });
    const files = await Promise.all(outputFiles.map(async file => {
        if (path.extname(file.path) === '.css') {
            const destination = path.join(output, 'css', path.basename(file.path));
            return [destination, browserStyles(file.text)];
        }
        const { code } = await transform(file.text, { target: 'es2022', minify: true, legalComments: 'eof' });
        return [file.path, code];
    }));
    for (const [destination, contents] of files) fs.writeFileSync(destination, contents);
}

export async function buildAssetDist(project, tasks) {
    const dist = path.join(project, 'dist');
    const output = fs.mkdtempSync(path.join(project, '.vanilla-build-'));
    const previous = output + '-previous';

    function managedDirectory(directory) {
        const resolved = fs.realpathSync(directory);
        if (resolved !== directory || path.dirname(resolved) !== project) {
            throw new Error('Unexpected asset directory: ' + resolved);
        }
        return resolved;
    }

    function removeWorkDirectory(directory) {
        fs.rmSync(managedDirectory(directory), { recursive: true, force: true, maxRetries: 5, retryDelay: 50 });
    }

    try {
        fs.mkdirSync(path.join(output, 'css'));
        fs.mkdirSync(path.join(output, 'js'));
        const results = await Promise.allSettled(tasks.map(task => task(output)));
        const failure = results.find(result => result.status === 'rejected');
        if (failure) throw failure.reason;

        for (let attempt = 0; fs.existsSync(dist); attempt++) {
            try {
                fs.renameSync(managedDirectory(dist), previous);
                break;
            } catch (error) {
                if (error.code === 'ENOENT') break;
                // A Windows preview can hold a file briefly while serving it.
                if (!['EPERM', 'EBUSY', 'EACCES'].includes(error.code) || attempt >= 40) throw error;
                await pause(100);
            }
        }
        try {
            fs.renameSync(managedDirectory(output), dist);
        } catch (error) {
            if (fs.existsSync(previous) && !fs.existsSync(dist)) {
                fs.renameSync(managedDirectory(previous), dist);
            }
            throw error;
        }
        console.log('Built CSS and JavaScript in dist/');
    } finally {
        if (fs.existsSync(output)) removeWorkDirectory(output);
        if (fs.existsSync(previous) && fs.existsSync(dist)) removeWorkDirectory(previous);
    }
}
