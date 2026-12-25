import { de, es, fr, it } from './shell-languages-eu.mjs';

export const shellLocales = {
    en: {name: 'English', flag: 'us', direction: 'ltr'},
    fr: {name: 'Français', flag: 'fr', direction: 'ltr'},
    it: {name: 'Italiano', flag: 'it', direction: 'ltr'},
    es: {name: 'Español', flag: 'es', direction: 'ltr'},
    de: {name: 'Deutsch', flag: 'de', direction: 'ltr'},
    ar: {name: 'العربية', flag: 'eg', direction: 'rtl'}
};

const arabic = {
    Dashboards: 'لوحات المعلومات', Operations: 'العمليات', Applications: 'التطبيقات', 'Basic elements': 'العناصر الأساسية',
    Components: 'المكوّنات', Forms: 'النماذج', Data: 'البيانات', Authentication: 'تسجيل الدخول',
    Pages: 'الصفحات', Layouts: 'التخطيطات', Workspace: 'مساحة العمل', Search: 'بحث', 'Search workspace': 'ابحث في مساحة العمل',
    'Display settings': 'إعدادات العرض', Appearance: 'المظهر', 'Color presets': 'الألوان', 'Analytical': 'التحليلات', Helpdesk: 'الدعم',
    'E-commerce': 'التجارة الإلكترونية', Accounting: 'المحاسبة', Logistics: 'اللوجستيات',
    'Business and teams': 'الأعمال والفِرق', 'Specialty examples': 'لوحات متخصصة', 'Bonus UI': 'عناصر واجهة إضافية',
    Library: 'المكتبة', Configuration: 'الإعدادات', 'All examples': 'كل الأمثلة', Documentation: 'دليل الاستخدام',
    Home: 'الرئيسية', Ops: 'العمليات', Apps: 'التطبيقات', Elements: 'العناصر', Cards: 'البطاقات',
    Auth: 'الدخول', 'Close section': 'إغلاق القسم', 'Icon rail': 'شريط الأيقونات', 'Toggle navigation': 'فتح أو إغلاق التنقل',
    'Close navigation': 'إغلاق التنقل', Navigation: 'التنقل', 'Main navigation': 'التنقل الرئيسي', Breadcrumb: 'مسار التنقل',
    'Skip to content': 'انتقل إلى المحتوى', 'Search the template': 'ابحث في القالب', 'Search pages': 'ابحث عن صفحة',
    'No pages match your search.': 'لا توجد صفحات تطابق بحثك.',
    'Launch apps': 'فتح التطبيقات', 'Interface language': 'لغة الواجهة', Language: 'اللغة',
    'Account menu': 'قائمة الحساب', 'Workspace administrator': 'مدير مساحة العمل', Profile: 'الملف الشخصي',
    'User profile': 'الملف الشخصي', 'Account settings': 'إعدادات الحساب', Security: 'الأمان',
    'Account security': 'أمان الحساب', 'Billing & subscription': 'الفوترة والاشتراك', 'Help & FAQ': 'المساعدة والأسئلة الشائعة',
    'Lock screen': 'قفل الشاشة', 'Sign out': 'تسجيل الخروج',
    Email: 'البريد', Chat: 'المحادثات', Calendar: 'التقويم', Kanban: 'كانبان', Tasks: 'المهام', 'To-do': 'قائمة المهام',
    Users: 'المستخدمون', Invoices: 'الفواتير', 'File Manager': 'مدير الملفات', POS: 'نقطة البيع',
    Notifications: 'الإشعارات', 'New notifications': 'إشعارات جديدة', 'New notification': 'إشعار جديد', 'All caught up': 'كل الإشعارات مقروءة',
    All: 'الكل', Unread: 'غير مقروءة', 'Mark all read': 'تحديد الكل كمقروء', 'Mark as read': 'تحديد كمقروء',
    'Mark as unread': 'تحديد كغير مقروء', 'Mute badge': 'كتم عدّاد الإشعارات', 'Unmute badge': 'إظهار عدّاد الإشعارات',
    'No unread notifications': 'لا توجد إشعارات غير مقروءة', 'Notification preferences': 'تفضيلات الإشعارات',
    'Review launch tasks': 'راجع مهام الإطلاق', 'Two tasks are ready for your review.': 'مهمتان جاهزتان للمراجعة.',
    'Invoice review pending': 'فاتورة بانتظار المراجعة', 'Check the latest billing update.': 'راجع آخر تحديث للفوترة.',
    'New message from Nora': 'رسالة جديدة من نورا', 'Follow up on the reporting handoff.': 'تابع تسليم التقارير.',
    'Weekly planning starts soon': 'التخطيط الأسبوعي سيبدأ قريبًا', 'Open the calendar to check the agenda.': 'افتح التقويم للاطلاع على جدول الأعمال.',
    'Project files updated': 'تم تحديث ملفات المشروع', 'The team added new files to the workspace.': 'أضاف الفريق ملفات جديدة لمساحة العمل.',
    'Just now': 'الآن', '15 min ago': 'منذ ١٥ دقيقة', '40 min ago': 'منذ ٤٠ دقيقة', '2 hr ago': 'منذ ساعتين', Yesterday: 'أمس',
    'Enter fullscreen': 'تفعيل ملء الشاشة', 'Exit fullscreen': 'الخروج من ملء الشاشة',
    'Use dark mode': 'تفعيل الوضع الداكن', 'Use light mode': 'تفعيل الوضع الفاتح'
};

const en = {'New notifications': 'new notifications', 'New notification': 'new notification'};
const translations = {en, ar: arabic, fr, it, es, de};

export const hasShellTranslation = (label, locale) => Object.hasOwn(translations[locale] ?? {}, label);
export const translateShell = (label, locale) => hasShellTranslation(label, locale) ? translations[locale][label] : label;
