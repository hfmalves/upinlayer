import { operationTypes } from '../data/operations.mjs';
import { read } from './dom.js';

export function recordsFor(kind) {
    const defaults = operationTypes[kind].records;
    const saved = read('operation-' + kind,defaults);
    if (kind !== 'campaigns') return saved;
    const current = new Map(saved.map(item => [item.id,item]));
    const standard = defaults.map(item => ({ ...item,...current.get(item.id),channel:item.channel }));
    return [...standard,...saved.filter(item => !defaults.some(seed => seed.id === item.id))];
}
