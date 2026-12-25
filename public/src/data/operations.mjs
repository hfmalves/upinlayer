export const orders = [
    {id:'2048',customer:'Nora Hassan',date:'2026-11-22',channel:'Direct web',payment:'Card',status:'Completed',items:[{name:'Desk kit',quantity:2,price:123}]},
    {id:'2047',customer:'River Studio',date:'2026-11-21',channel:'Partner',payment:'Bank transfer',status:'Processing',items:[{name:'Workspace chair',quantity:1,price:340},{name:'Setup service',quantity:1,price:40}]},
    {id:'2046',customer:'Sam Chen',date:'2026-11-21',channel:'Marketplace',payment:'Card',status:'Refunded',items:[{name:'Monitor arm',quantity:2,price:64}]},
    {id:'2045',customer:'Mira Ali',date:'2026-11-20',channel:'Direct web',payment:'Card',status:'Failed',items:[{name:'Cable tray',quantity:1,price:42}]},
    {id:'2044',customer:'Kareem Said',date:'2026-11-20',channel:'Retail',payment:'Card',status:'Completed',items:[{name:'Task lamp',quantity:2,price:44}]}
];

export const campaigns = [
    {id:'refresh',name:'Workspace refresh',channel:'Sponsored newsletter',revenue:4312,spend:680,change:'+18%',status:'Active',summary:'Promotes desk kits and task lamps to returning workspace customers.'},
    {id:'arrivals',name:'New arrivals',channel:'Paid search',revenue:2684,spend:520,change:'+12%',status:'Active',summary:'Highlights newly released task lamps and monitor arms.'},
    {id:'trial',name:'Trial remarketing',channel:'Display retargeting',revenue:1016,spend:390,change:'−4%',status:'Paused',summary:'Follows up with teams that have visited the workspace product pages.'},
    {id:'desk-search',name:'Desk setup search',channel:'Paid search',revenue:2865,spend:760,change:'+9%',status:'Active',summary:'Serves product ads against searches for monitor arms, cable trays and home-office accessories.'},
    {id:'team-kits',name:'Team workspace kits',channel:'Sponsored newsletter',revenue:1720,spend:359,change:'+6%',status:'Active',summary:'Promotes team purchasing kits through the operations and procurement newsletter.'},
    {id:'cart-return',name:'Cart recovery',channel:'Display retargeting',revenue:1408,spend:216,change:'+14%',status:'Active',summary:'Reaches shoppers who left a workspace or lighting product in their cart.'},
    {id:'studio-stories',name:'Studio setup stories',channel:'Paid social',revenue:932,spend:421,change:'+3%',status:'Active',summary:'Uses short workspace setup demos to introduce desk kits and task lamps to new buyers.'},
    {id:'partner-bundles',name:'Partner bundle launch',channel:'Paid social',revenue:568,spend:302,change:'−6%',status:'Paused',summary:'Promotes a limited bundle with selected workspace partners and tracks landing-page orders.'}
];

export const products = [
    {id:'DK-13',name:'Desk kit',category:'Desk accessories',price:123,stock:32,status:'In stock'},
    {id:'WC-09',name:'Workspace chair',category:'Seating',price:340,stock:4,status:'Low stock'},
    {id:'MA-44',name:'Monitor arm',category:'Desk accessories',price:64,stock:28,status:'In stock'},
    {id:'CT-22',name:'Cable tray',category:'Desk accessories',price:42,stock:0,status:'Out of stock'},
    {id:'TL-28',name:'Task lamp',category:'Lighting',price:44,stock:13,status:'In stock'}
];

export const transactions = [
    {id:'TX-0805',date:'2026-11-22',description:'Workspace order batch',category:'Sales',direction:'Income',amount:2450},
    {id:'TX-0804',date:'2026-11-21',description:'Cairo hub lease',category:'Operations',direction:'Expense',amount:1260},
    {id:'TX-0803',date:'2026-11-20',description:'Atlas Supply payment',category:'Invoices',direction:'Income',amount:1170},
    {id:'TX-0802',date:'2026-11-20',description:'Report hosting',category:'Infrastructure',direction:'Expense',amount:420},
    {id:'TX-0801',date:'2026-11-19',description:'Operations payroll',category:'Payroll',direction:'Expense',amount:1580}
];

export const shipments = [
    {id:'SH-5602',origin:'Cairo',destination:'Amman',carrier:'Canal Freight',packages:18,status:'Delivered',updated:'20 Nov, 15:45',events:[['20 Nov, 15:45','Delivered to Amman Depot'],['20 Nov, 09:10','Arrived for final-mile delivery'],['19 Nov, 07:25','Departed Cairo Hub']]},
    {id:'SH-5601',origin:'Riyadh',destination:'Dubai',carrier:'Atlas Transport',packages:12,status:'In transit',updated:'22 Nov, 09:20',events:[['22 Nov, 09:20','Cleared transfer checkpoint'],['22 Nov, 06:15','Departed Riyadh Hub']]},
    {id:'SH-5600',origin:'Dubai',destination:'Riyadh',carrier:'Atlas Transport',packages:26,status:'Delayed',updated:'Weather hold',events:[['22 Nov, 08:45','Shipment held for weather'],['21 Nov, 18:10','Loaded at Dubai Terminal']]},
    {id:'SH-5599',origin:'Amman',destination:'Cairo',carrier:'Canal Freight',packages:9,status:'In transit',updated:'22 Nov, 13:30',events:[['22 Nov, 13:30','Driver confirmed revised arrival'],['22 Nov, 07:40','Departed Amman Depot']]}
];

export const tickets = [
    {id:'TK-3104',subject:'Export omits two recently paid invoices',customer:'River Studio',queue:'Billing',owner:'Mira Ali',priority:'High',status:'Open',thread:[{author:'River Studio',message:'The November export is missing invoices INV-1040 and INV-1041.'}]},
    {id:'TK-3103',subject:'Shipment tracking link returns an error',customer:'Nora Hassan',queue:'Logistics',owner:'Kareem Said',priority:'Normal',status:'Pending',thread:[{author:'Nora Hassan',message:'The link for our latest transfer does not open.'},{author:'Kareem Said',message:'I requested a new tracking link from the depot.'}]},
    {id:'TK-3102',subject:'Change the contact email on an invoice',customer:'Atlas Supply',queue:'Billing',owner:'Sam Chen',priority:'Normal',status:'Open',thread:[{author:'Atlas Supply',message:'Please use the accounts mailbox for future invoices.'}]},
    {id:'TK-3101',subject:'Restore an archived report',customer:'Mira Ali',queue:'Workspace',owner:'Sam Chen',priority:'Low',status:'Closed',thread:[{author:'Mira Ali',message:'Could you help restore the archived expense report?'},{author:'Sam Chen',message:'The report is back in the workspace.'}]}
];

export const articles = [
    {id:'exports',title:'Export a report from the workspace',category:'Reporting',summary:'Choose a period and export the filtered rows to CSV.',steps:['Open the report explorer from Analytical.', 'Select a reporting period and search or filter by channel.', 'Choose Export CSV to save the rows currently shown.'],link:'dashboard-reports.html',label:'Open report explorer'},
    {id:'billing',title:'Update payment status on an invoice',category:'Billing',summary:'Check an invoice balance and record that it has been paid.',steps:['Open Invoices and select an invoice reference.', 'Review the recipient, due date, and line items.', 'Use Mark paid once payment has been recorded. The receivables view updates on reload.'],link:'app-invoices.html',label:'Open invoices'},
    {id:'delivery',title:'Review a delivery exception',category:'Logistics',summary:'Find delayed routes and review their latest tracking update.',steps:['Open Shipments and filter by Delayed.', 'Open a shipment reference to read its tracking history.', 'Update the status when the carrier confirms the new position.'],link:'logistics-shipments.html?status=Delayed',label:'Open delayed shipments'}
];

export const channelReports = [
    {name:'Direct web',region:'Egypt',sessions:18040,orders:368,revenue:18320},
    {name:'Marketplace',region:'Saudi Arabia',sessions:11450,orders:251,revenue:12095},
    {name:'Direct web',region:'United Arab Emirates',sessions:8120,orders:180,revenue:7690},
    {name:'Partner',region:'Jordan',sessions:5140,orders:98,revenue:4280},
    {name:'Retail',region:'Egypt',sessions:4300,orders:88,revenue:3740},
    {name:'Marketplace',region:'Tunisia',sessions:2760,orders:49,revenue:1995}
];

export const operationTypes = {
    orders: {records:orders,title:'Orders',route:'commerce-orders.html',detail:'commerce-order.html',statuses:['Processing','Completed','Refunded','Failed']},
    campaigns: {records:campaigns,title:'Campaigns',route:'commerce-campaigns.html',detail:'commerce-campaign.html',statuses:['Active','Paused']},
    products: {records:products,title:'Products',route:'commerce-products.html',statuses:['In stock','Low stock','Out of stock']},
    transactions: {records:transactions,title:'Transactions',route:'accounting-transactions.html',statuses:['Income','Expense']},
    shipments: {records:shipments,title:'Shipments',route:'logistics-shipments.html',detail:'logistics-shipment.html',statuses:['In transit','Delayed','Delivered']},
    tickets: {records:tickets,title:'Support tickets',route:'support-tickets.html',detail:'support-ticket.html',statuses:['Open','Pending','Closed']},
    articles: {records:articles,title:'Knowledge base',route:'support-knowledge.html',detail:'support-article.html',statuses:['Reporting','Billing','Logistics']}
};

export const operationStatus = {
    Active:'success', Paused:'secondary', Processing:'primary', Completed:'success', Refunded:'secondary',
    Failed:'danger', Paid:'success', Due:'warning', Overdue:'danger', 'In transit':'primary', Delayed:'warning',
    Delivered:'success', Open:'primary', Pending:'warning', Closed:'success', 'In stock':'success',
    'Low stock':'warning', 'Out of stock':'secondary', Income:'success', Expense:'danger'
};

export const lineTotal = lines => lines.reduce((sum,line) => sum + Math.round(line.price * 100) * line.quantity,0) / 100;

export const isOutstandingInvoice = item => ['Due','Overdue'].includes(item.status);
