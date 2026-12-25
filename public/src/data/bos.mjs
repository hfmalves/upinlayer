export const bosCategories = [
    { name: 'Drinks', icon: 'cup-straw', groups: ['Hot coffee', 'Iced coffee', 'Tea & matcha', 'Refreshers'] },
    { name: 'Kitchen', icon: 'egg-fried', groups: ['Sandwiches', 'Toast', 'Bowls', 'Flatbreads'] },
    { name: 'Bakery', icon: 'cake2', groups: ['Pastries', 'Muffins', 'Desserts'] }
];

export const bosProducts = [
    ['CF-101', 'Cappuccino', 'Hot coffee', 450, 34, 'cappuccino'],
    ['CF-102', 'Iced vanilla latte', 'Iced coffee', 525, 23, 'iced-latte'],
    ['TE-101', 'Iced matcha latte', 'Tea & matcha', 575, 18, 'matcha'],
    ['DR-101', 'Strawberry soda', 'Refreshers', 475, 16, 'berry-soda'],
    ['BK-101', 'Butter croissant', 'Pastries', 350, 13, 'croissant'],
    ['BK-102', 'Blueberry muffin', 'Muffins', 375, 11, 'muffin'],
    ['KT-101', 'Chicken pesto melt', 'Sandwiches', 1050, 16, 'sandwich'],
    ['KT-102', 'Avocado toast', 'Toast', 875, 14, 'avocado-toast'],
    ['KT-103', 'Garden grain bowl', 'Bowls', 1175, 12, 'grain-bowl'],
    ['KT-104', 'Tomato mozzarella flatbread', 'Flatbreads', 1125, 8, 'flatbread'],
    ['BK-103', 'Chocolate brownie', 'Desserts', 425, 19, 'brownie'],
    ['DR-102', 'Sparkling lemonade', 'Refreshers', 450, 21, 'lemonade'],
    ['CF-103', 'Flat white', 'Hot coffee', 425, 30, 'cappuccino'],
    ['CF-104', 'Iced caramel latte', 'Iced coffee', 550, 17, 'iced-latte'],
    ['TE-102', 'Vanilla matcha latte', 'Tea & matcha', 625, 15, 'matcha'],
    ['KT-105', 'Chicken grain bowl', 'Bowls', 1275, 10, 'grain-bowl'],
    ['KT-106', 'Pesto flatbread', 'Flatbreads', 1180, 7, 'flatbread'],
    ['BK-104', 'Almond croissant', 'Pastries', 425, 0, 'croissant'],
    ['BK-105', 'Mixed berry muffin', 'Muffins', 395, 10, 'muffin'],
    ['DR-103', 'Strawberry lemonade', 'Refreshers', 525, 17, 'berry-soda']
].map(([id, name, group, price, stock, photo], index) => ({
    id, name, group, price, stock, photo, barcode: String(200001 + index),
    category: bosCategories.find(category => category.groups.includes(group)).name
}));

export const bosInventory = new Map(bosProducts.map(product => [product.id, product]));
export const bosMoney = cents => moneyFormatter.format(cents / 100);
const moneyFormatter = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });

export function bosOrder(number, items = {}) {
    return { number, items, customer: '', discount: 0, tax: 0, held: false };
}

export const initialBosState = {
    active: 1,
    nextOrder: 2,
    shiftOpen: true,
    orders: [bosOrder(1, { 'CF-102': 2, 'BK-101': 1, 'KT-101': 1 })],
    sales: [],
    customers: [
        { id: 'customer-1', name: 'Maya Hassan', email: 'maya@example.com', phone: '555-0101' },
        { id: 'customer-2', name: 'Omar Nabil', email: 'omar@example.com', phone: '555-0102' },
        { id: 'customer-3', name: 'Nour Adel', email: 'nour@example.com', phone: '555-0103' }
    ]
};

export function bosTotals(order) {
    const lines = Object.entries(order?.items || {}).map(([id, quantity]) => ({ ...bosInventory.get(id), quantity }));
    const quantity = lines.reduce((sum, line) => sum + line.quantity, 0);
    const subtotal = lines.reduce((sum, line) => sum + line.quantity * line.price, 0);
    const discount = Math.round(subtotal * (order?.discount || 0) / 100);
    const tax = Math.round((subtotal - discount) * (order?.tax || 0) / 100);
    return { lines, quantity, subtotal, discount, tax, total: subtotal - discount + tax };
}

export function bosStock(state) {
    const available = new Map(bosProducts.map(product => [product.id, product.stock]));
    for (const order of state.orders) {
        for (const [id, count] of Object.entries(order.items)) available.set(id, available.get(id) - count);
    }
    for (const sale of state.sales) {
        if (sale.returned) continue;
        for (const { id, quantity } of sale.lines) available.set(id, available.get(id) - quantity);
    }
    return available;
}
