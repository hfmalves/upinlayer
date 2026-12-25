export const people = [
    { id: 'nora', name: 'Nora Hassan', email: 'nora@example.test', role: 'Admin', department: 'Design', status: 'Active' },
    { id: 'sam', name: 'Sam Chen', email: 'sam@example.test', role: 'Editor', department: 'Support', status: 'Offline' },
    { id: 'mira', name: 'Mira Ali', email: 'mira@example.test', role: 'Analyst', department: 'Accounting', status: 'Active' },
    { id: 'kareem', name: 'Kareem Said', email: 'kareem@example.test', role: 'Viewer', department: 'Logistics', status: 'Active' },
    { id: 'leila', name: 'Leila Nasser', email: 'leila@example.test', role: 'Editor', department: 'Operations', status: 'Active' },
    { id: 'daniel', name: 'Daniel Kim', email: 'daniel@example.test', role: 'Analyst', department: 'Accounting', status: 'Active' },
    { id: 'yara', name: 'Yara Hamdy', email: 'yara@example.test', role: 'Editor', department: 'Support', status: 'Invited' },
    { id: 'tarek', name: 'Tarek Mansour', email: 'tarek@example.test', role: 'Viewer', department: 'Logistics', status: 'Offline' },
    { id: 'amna', name: 'Amna Rashid', email: 'amna@example.test', role: 'Admin', department: 'Operations', status: 'Active' },
    { id: 'omar', name: 'Omar Saleh', email: 'omar@example.test', role: 'Editor', department: 'Design', status: 'Invited' },
    { id: 'jana', name: 'Jana Aziz', email: 'jana@example.test', role: 'Viewer', department: 'Logistics', status: 'Active' },
    { id: 'helena', name: 'Helena Ortiz', email: 'helena@example.test', role: 'Analyst', department: 'Accounting', status: 'Offline' },
    { id: 'malik', name: 'Malik Fawzy', email: 'malik@example.test', role: 'Editor', department: 'Support', status: 'Active' },
    { id: 'sara', name: 'Sara Mansour', email: 'sara@example.test', role: 'Viewer', department: 'Operations', status: 'Invited' }
];

export const contacts = [
    { id:'nora', name:'Nora Hassan', status:'Available', department:'Design', unread:2, messages:[
        { from:'them',text:'Morning! The updated dashboard is ready for review.',time:'09:18' },
        { from:'them',text:'I’ve checked the responsive layouts. Could you take a look at the order status labels before the afternoon meeting?',time:'09:19' },
        { from:'me',text:'Yes. I’ll check the reports and leave notes before 13:00.',time:'09:24' },
        { from:'them',text:'Perfect. If you see anything that changes the handoff, add it to the delivery board so Kareem sees it too.',time:'09:27' }
    ] },
    { id:'support', name:'Support handoff', status:'Team conversation', department:'Support', unread:3, messages:[
        { from:'them',author:'Sam Chen',text:'Six tickets are waiting on a reply. Two need follow-up before the end of shift.',time:'09:05' },
        { from:'them',author:'Yara Hamdy',text:'I’ll take the two billing tickets. Please send the other four to the afternoon queue.',time:'09:11' }
    ] },
    { id:'sam', name:'Sam Chen', status:'Offline', department:'Support', messages:[{ from:'them',text:'I’ve added notes to the support handoff.',time:'08:45' }] },
    { id:'mira', name:'Mira Ali', status:'Available', department:'Accounting', messages:[{ from:'them',text:'Can you confirm the invoice totals?',time:'08:30' }] },
    { id:'kareem', name:'Kareem Said', status:'Available', department:'Logistics', messages:[{ from:'them',text:'Cairo’s first departure is confirmed. The second is waiting on a loading slot.',time:'08:12' }] },
    { id:'leila', name:'Leila Nasser', status:'Offline', department:'Operations', messages:[{ from:'them',text:'The weekly review agenda is on the team calendar.',time:'08:00' }] },
    { id:'daniel', name:'Daniel Kim', status:'Available', department:'Accounting', messages:[{ from:'them',text:'The November reconciliation worksheet is ready for your review.',time:'07:40' }] },
    { id:'delivery', name:'Dispatch team', status:'Team conversation', department:'Logistics', messages:[
        { from:'them',author:'Tarek Mansour',text:'The north depot has room for the two rescheduled pallets.',time:'07:30' }
    ] }
];

export const messages = [
    { id:'mail-1', name:'Nora Hassan', address:'nora@example.test', subject:'Dashboard review', body:'Hi team,\n\nThe sales and helpdesk dashboards are ready for Thursday’s handoff. Please review the order status labels and confirm the totals in the returns view before 13:00.\n\nUse the delivery board to flag anything that would block the release. I’ll bring the open items to the afternoon review.\n\nThanks,\nNora', folder:'Inbox', read:false, starred:false, time:'10:42', tag:'Design', tone:'purple' },
    { id:'mail-2', name:'Mira Ali', address:'mira@example.test', subject:'Receivables summary', body:'The accounting summary includes three outstanding invoices. The due dates are listed in the invoice workspace.\n\nPlease confirm whether the payment from Canal Works belongs to the November reporting setup invoice. I have left it unapplied in the sample register for now.\n\nMira', folder:'Inbox', read:false, starred:true, time:'09:34', tag:'Accounting', tone:'green' },
    { id:'mail-3', name:'Sam Chen', address:'sam@example.test', subject:'Support queue notes', body:'The morning queue has been assigned. Two tickets need a follow-up before the end of day.\n\nThe handoff notes are in the support chat.', folder:'Inbox', read:true, time:'08:51', tag:'Support' },
    { id:'mail-5', name:'Kareem Said', address:'kareem@example.test', subject:'Cairo delivery window confirmed', body:'The Cairo loading bay will be open from 08:30 to 11:00. Please move Friday’s departure to that window and let the warehouse team know.', folder:'Inbox', read:false, time:'Yesterday', tag:'Logistics', tone:'green' },
    { id:'mail-6', name:'Leila Nasser', address:'leila@example.test', subject:'Agenda for the weekly handoff', body:'We’ll cover orders in review, the two waiting decisions and the next delivery window. Please add any remaining items to the calendar event.', folder:'Inbox', read:true, time:'Yesterday', tag:'Operations', tone:'purple' },
    { id:'mail-7', name:'Daniel Kim', address:'daniel@example.test', subject:'November payment reconciliation', body:'I’ve checked the settled invoices against the November worksheet. There are two differences that I’ll cover in the next accounting call.', folder:'Inbox', read:true, time:'Nov 19', tag:'Accounting' },
    { id:'mail-8', name:'Yara Hamdy', address:'yara@example.test', subject:'New starter requests', body:'Can you grant the new starters viewer access and send them the team directory link? Their invitations are already in the directory.', folder:'Inbox', read:true, time:'Nov 18', tag:'Support', tone:'purple' },
    { id:'mail-4', name:'Kareem Said', address:'kareem@example.test', subject:'Re: Delivery report', body:'Thanks for the update. I will review the Cairo and Amman batches.', folder:'Sent', read:true, time:'Yesterday', tag:'Logistics' },
    { id:'mail-9', name:'Leila Nasser', address:'leila@example.test', subject:'Handoff notes received', body:'Thanks, Leila. I’ve attached the open decisions to the project board and assigned the follow-up to the right team.', folder:'Sent', read:true, time:'Nov 17' },
    { id:'mail-10', name:'Tarek Mansour', address:'tarek@example.test', subject:'October depot inventory', body:'The October count is complete. The warehouse team reconciled the two disputed pallets.', folder:'Archive', read:true, time:'Oct 31' }
];

export const taskStates = ['To do','In progress','Review','Done'];
export const taskPriorities = ['Normal','High','Low'];
export const taskSeed = [
    { id:'task-1', title:'Review sales report', owner:'Nora Hassan', due:'2026-11-26', priority:'High', status:'In progress', notes:'Check returns and campaign attribution.' },
    { id:'task-2', title:'Update delivery windows', owner:'Kareem Said', due:'2026-11-27', priority:'Normal', status:'To do', notes:'Confirm the Cairo and Amman schedules.' },
    { id:'task-3', title:'Reconcile payments', owner:'Mira Ali', due:'2026-11-25', priority:'High', status:'To do', notes:'Match recent remittances to open invoices.' },
    { id:'task-4', title:'Assign support handoff', owner:'Sam Chen', due:'2026-11-22', priority:'Low', status:'Done', notes:'Reviewed by the afternoon team.' },
    { id:'task-5', title:'Verify warehouse addresses', owner:'Leila Nasser', due:'2026-11-28', priority:'Normal', status:'To do', notes:'Compare the address list against the two active depots.' },
    { id:'task-6', title:'Check overdue follow-ups', owner:'Daniel Kim', due:'2026-11-28', priority:'High', status:'In progress', notes:'Review the outstanding balance with Accounting.' },
    { id:'task-7', title:'Draft the handoff agenda', owner:'Amna Rashid', due:'2026-11-26', priority:'Normal', status:'In progress', notes:'Collect decisions from Design and Logistics.' },
    { id:'task-8', title:'Verify new starter access', owner:'Yara Hamdy', due:'2026-11-24', priority:'Normal', status:'Done', notes:'Invite the support team and verify the Viewer role.' },
    { id:'task-9', title:'Publish dashboard notes', owner:'Omar Saleh', due:'2026-11-21', priority:'Low', status:'Done', notes:'Share the changelog in the team channel.' },
    { id:'task-10', title:'Approve returns figures', owner:'Mira Ali', due:'2026-11-24', priority:'High', status:'Review', notes:'Review the reconciled returns report before publishing.' },
    { id:'task-11', title:'Review north depot handoff', owner:'Kareem Said', due:'2026-11-23', priority:'Normal', status:'Review', notes:'Confirm pallet numbers and check the revised route.' },
    { id:'task-12', title:'Review viewer permissions', owner:'Jana Aziz', due:'2026-11-19', priority:'Low', status:'Review', notes:'Check that the directory reflects the approved role assignments.' }
];

export const todoSeed = [
    { id:'todo-1', title:'Check the order summary', done:false },
    { id:'todo-2', title:'Send the delivery update', done:false },
    { id:'todo-3', title:'Review account requests', done:true },
    { id:'todo-4', title:'Share the support handoff notes', done:false },
    { id:'todo-5', title:'Check November invoice references', done:true },
    { id:'todo-6', title:'Confirm tomorrow’s review time', done:false }
];

export const invoiceStatuses = ['Due','Overdue','Paid','Draft','Cancelled'];
export const invoiceSeed = [
    { id:'INV-1042', customer:'River Studio', email:'billing@river.example.test', due:'2026-11-29', status:'Due', lines:[{title:'Workspace design',quantity:12,price:200}] },
    { id:'INV-1041', customer:'Canal Works', email:'accounts@canal.example.test', due:'2026-11-14', status:'Overdue', lines:[{title:'Reporting setup',quantity:3,price:228.50}] },
    { id:'INV-1040', customer:'Atlas Supply', email:'billing@atlas.example.test', due:'2026-11-19', status:'Paid', lines:[{title:'Delivery dashboard',quantity:2,price:425},{title:'Deployment review',quantity:4,price:80}] },
    { id:'INV-1039', customer:'Wadi Market', email:'billing@wadi.example.test', due:'2026-11-24', status:'Due', lines:[{title:'Storefront support',quantity:6,price:110},{title:'Analytics handoff',quantity:2,price:175}] },
    { id:'INV-1038', customer:'Palm Logistics', email:'accounts@palm.example.test', due:'2026-11-20', status:'Overdue', lines:[{title:'Shipment reports',quantity:3,price:285}] },
    { id:'INV-1037', customer:'Cedar Health', email:'billing@cedar.example.test', due:'2026-11-15', status:'Paid', lines:[{title:'Directory setup',quantity:8,price:120}] },
    { id:'INV-1036', customer:'Juniper Digital', email:'finance@juniper.example.test', due:'2026-11-10', status:'Paid', lines:[{title:'Dashboard configuration',quantity:4,price:290}] },
    { id:'INV-1035', customer:'Olive Retail', email:'finance@olive.example.test', due:'2026-11-30', status:'Draft', lines:[{title:'Fulfillment dashboard',quantity:8,price:160}] },
    { id:'INV-1034', customer:'Red Sea Foods', email:'billing@redsea.example.test', due:'2026-11-25', status:'Due', lines:[{title:'Production reporting',quantity:5,price:240}] },
    { id:'INV-1033', customer:'Delta Courier', email:'accounts@delta.example.test', due:'2026-11-14', status:'Cancelled', lines:[{title:'Dispatch prototype',quantity:2,price:250}] },
    { id:'INV-1032', customer:'Acacia Systems', email:'billing@acacia.example.test', due:'2026-11-28', status:'Draft', lines:[{title:'Permissions review',quantity:3,price:190}] }
];
