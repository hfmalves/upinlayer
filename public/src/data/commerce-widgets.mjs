import { products } from './operations.mjs';

const productMedia = {
    'DK-13':{ image:'desk-kit', glyph:'grid-3x3-gap', tone:'blue' },
    'WC-09':{ image:'chair', glyph:'person-workspace', tone:'teal' },
    'MA-44':{ image:'monitor-arm', glyph:'display', tone:'purple' },
    'CT-22':{ image:'cable-tray', glyph:'hdd-rack', tone:'blue' },
    'TL-28':{ image:'task-lamp', glyph:'lamp', tone:'orange' },
    'DM-17':{ glyph:'border-outer', tone:'teal' },
    'LR-31':{ image:'laptop-riser', glyph:'laptop', tone:'purple' },
    'CO-49':{ glyph:'usb-symbol', tone:'orange' }
};

export function mediaForProduct(id) {
    return productMedia[id] || { glyph:'box-seam', tone:'blue' };
}

export const trendingProducts = [
    { ...products[0], units:498, growth:'+18.6%' },
    { ...products[4], units:364, growth:'+11.2%' },
    { ...products[2], units:285, growth:'+9.3%' },
    { ...products[1], units:216, growth:'+6.5%' },
    { id:'DM-17', name:'Felt desk mat', category:'Desk accessories', units:183, growth:'+4.2%' },
    { ...products[3], units:151, growth:'+2.8%' },
    { id:'LR-31', name:'Walnut monitor riser', category:'Computer stands', units:129, growth:'−3.1%' },
    { id:'CO-49', name:'Cable organizer', category:'Desk accessories', units:111, growth:'−4.6%' }
];

export const topSellers = [
    { name:'Nora Hassan', company:'Studio North', category:'Desk accessories', earnings:28420, photo:'nora', tone:'purple' },
    { name:'Sam Chen', company:'Harbor Works', category:'Seating', earnings:23180, photo:'sam', tone:'blue' },
    { name:'Mira Ali', company:'Lumina Studio', category:'Lighting', earnings:21460, photo:'mira', tone:'green' },
    { name:'Kareem Said', company:'Canal Market', category:'Computer stands', earnings:18920, photo:'kareem', tone:'blue' },
    { name:'Lina Morales', company:'Mesa Workshop', category:'Desk accessories', earnings:16890, photo:'lina', tone:'purple' },
    { name:'Jamal Brooks', company:'Union Office', category:'Seating', earnings:14310, photo:'jamal', tone:'green' },
    { name:'Lara Youssef', company:'Tala Design', category:'Lighting', earnings:13160, tone:'blue' },
    { name:'Ravi Mehta', company:'Milo Supply', category:'Storage', earnings:10840, tone:'purple' }
];

export const paymentActivity = [
    { method:'PayPal', note:'Marketplace payout', icon:'paypal', tone:'purple', amount:420 },
    { method:'Visa card', note:'Order refund', icon:'credit-card-2-front', tone:'blue', amount:-250 },
    { method:'Bank transfer', note:'Retail settlement', icon:'bank', tone:'teal', amount:603 },
    { method:'Merchant credit', note:'Partner credit', icon:'cash-coin', tone:'green', amount:180 },
    { method:'PayPal', note:'Order refund', icon:'paypal', tone:'purple', amount:-89 },
    { method:'Mastercard', note:'Direct web settlement', icon:'credit-card-2-front', tone:'orange', amount:485 }
];
