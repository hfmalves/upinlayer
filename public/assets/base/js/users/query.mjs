export function selectDirectory(records, filters, sort, locale) {
    const normalize = value => String(value ?? '').toLocaleLowerCase(locale).trim();
    const contains = (value, term) => normalize(value).includes(normalize(term));
    const matches = records.filter(row => {
        return contains([row.name,row.email,row.phone,row.group].join(' '), filters.search) &&
            contains([row.name,row.email].join(' '),filters.name) && contains(row.phone,filters.phone) &&
            (!filters.group || row.group === filters.group) &&
            (!filters.status || (filters.status === 'blocked' ? row.blocked : filters.status === 'active' ? row.active : !row.active)) &&
            (!filters.factor || Number(row.two_factor_enabled) === Number(filters.factor)) &&
            (!filters.verified || Number(Boolean(row.email_verified_at)) === Number(filters.verified)) &&
            (!filters.created_at || String(row.created_at || '').slice(0,10) === filters.created_at) &&
            (!filters.last_login_at || String(row.last_login_at || '').slice(0,10) === filters.last_login_at);
    });
    const value = row => ({status:row.blocked ? 2 : Number(row.active),two_factor:Number(row.two_factor_enabled),verified:Number(Boolean(row.email_verified_at))}[sort.field] ?? row[sort.field]);
    return matches.sort((a,b) => {
        const left = value(a), right = value(b);
        if (left == null || left === '') return right == null || right === '' ? 0 : 1;
        if (right == null || right === '') return -1;
        return (typeof left === 'number' ? left - right : String(left).localeCompare(String(right),locale,{numeric:true})) * sort.direction;
    });
}
