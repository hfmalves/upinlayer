const storeName = 'attachments';
let database;
const urls = new Map();

function openMediaStore() {
    database ||= new Promise((resolve,reject) => {
        const request = indexedDB.open('ah-admin:chat-media',1);
        request.onupgradeneeded = () => request.result.createObjectStore(storeName);
        request.onerror = () => reject(request.error);
        request.onblocked = () => reject(new Error('Chat storage is busy.'));
        request.onsuccess = () => {
            const connection = request.result;
            connection.onversionchange = () => {
                connection.close();
                database = undefined;
            };
            resolve(connection);
        };
    }).catch(error => {
        database = undefined;
        throw error;
    });
    return database;
}

export async function saveMedia(entries) {
    const connection = await openMediaStore();
    await new Promise((resolve,reject) => {
        const transaction = connection.transaction(storeName,'readwrite');
        const store = transaction.objectStore(storeName);
        transaction.oncomplete = resolve;
        transaction.onabort = () => reject(transaction.error);
        for (const entry of entries) store.put(entry.file,entry.id);
    });
}

export function mediaUrl(id) {
    if (!urls.has(id)) {
        urls.set(id,openMediaStore().then(connection => new Promise((resolve,reject) => {
            const request = connection.transaction(storeName).objectStore(storeName).get(id);
            request.onsuccess = () => resolve(request.result ? URL.createObjectURL(request.result) : '');
            request.onerror = () => reject(request.error);
        })).catch(() => {
            urls.delete(id);
            return '';
        }));
    }
    return urls.get(id);
}

export function voiceCapture({ onState, onRecording, onError }) {
    let session;
    function stop(discard = false) {
        if (!session) return;
        session.discard = discard;
        if (session.recorder?.state === 'recording') session.recorder.stop();
        if (discard) session.stream?.getTracks().forEach(track => track.stop());
    }
    window.addEventListener('pagehide',() => stop(true));

    async function start(contact) {
        if (session) return;
        if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
            onError('Recording is unavailable here. Attach an existing audio file.');
            return;
        }
        const current = { contact, discard:false };
        session = current;
        onState('requesting');
        const cleanup = () => {
            clearTimeout(current.timer);
            current.stream?.getTracks().forEach(track => track.stop());
            session = undefined;
            onState('idle');
        };
        try {
            current.stream = await navigator.mediaDevices.getUserMedia({ audio:true });
            if (current.discard) { cleanup(); return; }
            const recorder = new MediaRecorder(current.stream);
            current.recorder = recorder;
            const chunks = [];
            recorder.ondataavailable = event => { if (event.data.size) chunks.push(event.data); };
            recorder.onerror = () => {
                current.discard = true;
                onError('Recording stopped unexpectedly. Try again or attach an audio file.');
            };
            recorder.onstop = () => {
                cleanup();
                if (!current.discard && chunks.length) {
                    const type = recorder.mimeType || chunks[0].type;
                    const extension = type.includes('mp4') ? 'm4a' : type.includes('ogg') ? 'ogg' : 'webm';
                    onRecording(current.contact,new File(chunks,'Voice message.' + extension,{ type }));
                }
            };
            recorder.start();
            current.timer = setTimeout(stop,60000);
            onState('recording');
        } catch (error) {
            cleanup();
            if (current.discard) return;
            onError(error.name === 'NotAllowedError'
                ? 'Microphone permission was declined. Allow access in your browser or attach an audio file.'
                : 'A microphone is unavailable. Connect one and try again, or attach an audio file.');
        }
    }

    return { start, stop };
}

window.addEventListener('pagehide',event => {
    if (event.persisted) return;
    for (const url of urls.values()) void url.then(value => value && URL.revokeObjectURL(value));
    urls.clear();
});
