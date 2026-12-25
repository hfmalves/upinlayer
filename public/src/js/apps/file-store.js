import { demoFiles, fileKey, fileKind, fileRoot } from '../../data/file-manager.mjs';
import { uid } from '../dom.js';

const metadata = 'entries';
const contents = 'contents';
let database;

function openStore() {
    database ||= new Promise((resolve, reject) => {
        const request = indexedDB.open('ah-admin:file-manager', 1);
        request.onupgradeneeded = () => {
            const entries = request.result.createObjectStore(metadata, { keyPath: 'id' });
            entries.createIndex('siblings', ['parent', 'key'], { unique: true });
            request.result.createObjectStore(contents);
            for (const entry of demoFiles) entries.add(entry);
        };
        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const connection = request.result;
            connection.onversionchange = () => {
                connection.close();
                database = undefined;
            };
            connection.onclose = () => { database = undefined; };
            resolve(connection);
        };
    }).catch(error => {
        database = undefined;
        throw error;
    });
    return database;
}

async function getRecord(store, key) {
    const connection = await openStore();
    return new Promise((resolve, reject) => {
        const entries = connection.transaction(store).objectStore(store);
        const request = key === undefined ? entries.getAll() : entries.get(key);
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

export const listFiles = () => getRecord(metadata);
export const getFileBlob = id => getRecord(contents, id);

async function updateFiles(change) {
    const connection = await openStore();
    return new Promise((resolve, reject) => {
        const transaction = connection.transaction([metadata, contents], 'readwrite');
        let problem;
        const abort = message => {
            problem = new Error(message);
            transaction.abort();
        };
        transaction.oncomplete = () => resolve();
        transaction.onerror = event => { problem ||= event.target.error; };
        transaction.onabort = () => reject(problem || transaction.error || new Error('The change could not be saved.'));
        change(transaction.objectStore(metadata), transaction.objectStore(contents), abort);
    });
}

function withFolder(entries, parent, insert, abort) {
    if (parent === fileRoot) {
        insert();
        return;
    }
    const request = entries.get(parent);
    request.onsuccess = () => {
        if (request.result?.kind !== 'folder') abort('This folder is no longer available.');
        else insert();
    };
}

function validateName(value) {
    const name = value.trim();
    if (!name || name === '.' || name === '..' || name.length > 255 || /[/\\\x00-\x1f\x7f]/.test(name)) {
        throw new Error('Use 1 to 255 characters and leave out slashes and control characters.');
    }
    return name;
}

export async function createFileFolder(parent, value) {
    const name = validateName(value);
    const entry = { id: uid(), parent, name, key: fileKey(name), kind: 'folder', size: 0, modified: Date.now() };
    await updateFiles((entries, blobs, abort) => withFolder(entries, parent, () => entries.add(entry), abort));
    return entry.id;
}

export async function uploadFiles(parent, files) {
    const records = files.map(file => {
        const name = validateName(file.name);
        const { size, type } = file;
        const entry = {
            id: uid(), parent, name, size, type, key: fileKey(name),
            kind: fileKind({ name, type }), modified: file.lastModified || Date.now()
        };
        return { file, entry };
    });
    await updateFiles((entries, blobs, abort) => withFolder(entries, parent, () => {
        for (const { file, entry } of records) {
            entries.add(entry);
            blobs.add(file, entry.id);
        }
    }, abort));
    return records.map(({ entry }) => entry.id);
}

export async function renameFile(id, value) {
    const name = validateName(value);
    await updateFiles((entries, blobs, abort) => {
        const request = entries.get(id);
        request.onsuccess = () => {
            const entry = request.result;
            if (!entry) {
                abort('This item is no longer available.');
                return;
            }
            entries.put({
                ...entry, name, key: fileKey(name),
                kind: entry.kind === 'folder' ? 'folder' : fileKind({ name, type: entry.type })
            });
        };
    });
}

export function removeFile(id) {
    return updateFiles((entries, blobs, abort) => {
        const request = entries.getAll();
        request.onsuccess = () => {
            const children = new Map();
            let found = false;
            for (const entry of request.result) {
                found ||= id === entry.id;
                if (!children.has(entry.parent)) children.set(entry.parent, []);
                children.get(entry.parent).push(entry.id);
            }
            if (!found) {
                abort('This item is no longer available.');
                return;
            }
            const pending = [id];
            while (pending.length) {
                const item = pending.pop();
                entries.delete(item);
                blobs.delete(item);
                for (const child of children.get(item) || []) pending.push(child);
            }
        };
    });
}
