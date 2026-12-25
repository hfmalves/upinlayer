export const plans = [
    {
        name: 'Starter',
        month: 19,
        year: 190,
        seats: 1,
        storage: 5,
        support: 'Email',
        audience: 'Independent work',
        features: ['Personal workspace', 'Reports and exports', '5 GB file storage']
    },
    {
        name: 'Team',
        month: 49,
        year: 490,
        seats: 10,
        storage: 50,
        support: 'Priority email',
        audience: 'Teams working together',
        features: ['Shared projects and inbox', 'Team roles and activity', '50 GB file storage']
    },
    {
        name: 'Operations',
        month: 89,
        year: 890,
        seats: 50,
        storage: 250,
        support: 'Priority queue',
        audience: 'Multi-team operations',
        features: ['Multiple workspaces', 'Advanced reporting', '250 GB file storage']
    }
];

export const sampleWallet = [
    { id: 'travel', network: 'Visa', last4: '4242', expiry: '08/29', label: 'Studio expenses' },
    { id: 'office', network: 'Mastercard', last4: '4444', expiry: '11/28', label: 'Operations' },
    { id: 'reserve', network: 'Amex', last4: '0005', expiry: '05/30', label: 'Reserve' }
];

export const receipts = [
    { id: 'AH-2611', date: '2026-11-01', plan: 'Team', amount: 49 },
    { id: 'AH-2610', date: '2026-10-01', plan: 'Team', amount: 49 },
    { id: 'AH-2609', date: '2026-09-01', plan: 'Starter', amount: 19 }
];

export const profileDefaults = {
    name: 'Alex Morgan',
    email: 'alex@example.test',
    timezone: 'Africa/Cairo',
    digest: true,
    company: 'Northline Studio',
    city: 'Cairo',
    role: 'Workspace administrator',
    bio: 'I help our design, operations and support teams turn weekly plans into shipped work.'
};

export const portfolio = [
    {
        name: 'Storefront refresh',
        team: 'Commerce',
        icon: 'bag',
        progress: 75,
        due: '28 Nov',
        owner: 'Nora Hassan',
        stage: 'In progress',
        href: 'commerce-campaigns.html'
    },
    {
        name: 'Winter delivery schedule',
        team: 'Logistics',
        icon: 'truck',
        progress: 42,
        due: '04 Dec',
        owner: 'Kareem Said',
        stage: 'In progress',
        href: 'logistics-shipments.html'
    },
    {
        name: 'Monthly close',
        team: 'Accounting',
        icon: 'receipt',
        progress: 88,
        due: '30 Nov',
        owner: 'Mira Ali',
        stage: 'In review',
        href: 'accounting-receivables.html'
    },
    {
        name: 'Service review',
        team: 'Support',
        icon: 'headset',
        progress: 100,
        due: '18 Nov',
        owner: 'Sam Chen',
        stage: 'Completed',
        href: 'support-tickets.html'
    }
];
