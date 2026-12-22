<?php

return [
    /*
    |--------------------------------------------------------------------------
    | مجموعات الصلاحيات المفصلة
    |--------------------------------------------------------------------------
    | كل مجموعة تمثل قسماً في لوحة التحكم، وكل صلاحية تمثل إجراءً محدداً.
    | تُستخدم هذه الخريطة في نماذج الأدوار والموظفين وفي التحقق من الصلاحيات.
    */
    'groups' => [
        'orders' => [
            'label' => 'الطلبات',
            'icon' => 'fa-shopping-bag',
            'permissions' => [
                'orders.view' => 'عرض قائمة الطلبات وتفاصيلها',
                'orders.update_status' => 'تحديث حالة الطلب وملاحظات التتبع',
                'orders.mark_read' => 'تعليم الطلبات كمقروءة',
                'orders.delete' => 'حذف الطلبات',
            ],
        ],
        'reports' => [
            'label' => 'التقارير وسجل النشاطات',
            'icon' => 'fa-chart-line',
            'permissions' => [
                'reports.view' => 'عرض صفحة التقارير والإحصائيات',
                'reports.export' => 'تصدير تقارير الطلبات والمنتجات (Excel / PDF)',
                'activity.view' => 'عرض سجل النشاطات',
            ],
        ],
        'products' => [
            'label' => 'المنتجات والمخزون',
            'icon' => 'fa-box-open',
            'permissions' => [
                'products.view' => 'عرض قائمة المنتجات',
                'products.create' => 'إضافة منتجات جديدة',
                'products.edit' => 'تعديل المنتجات والأسعار والمخزون',
                'products.delete' => 'حذف المنتجات',
            ],
        ],
        'categories' => [
            'label' => 'التصنيفات',
            'icon' => 'fa-tags',
            'permissions' => [
                'categories.view' => 'عرض التصنيفات',
                'categories.create' => 'إضافة تصنيفات جديدة',
                'categories.edit' => 'تعديل التصنيفات',
                'categories.delete' => 'حذف التصنيفات',
            ],
        ],
        'shipping' => [
            'label' => 'أسعار التوصيل',
            'icon' => 'fa-truck-fast',
            'permissions' => [
                'shipping.view' => 'عرض أسعار التوصيل',
                'shipping.create' => 'إضافة منطقة توصيل جديدة',
                'shipping.edit' => 'تعديل أسعار ومناطق التوصيل',
                'shipping.delete' => 'حذف مناطق التوصيل',
            ],
        ],
        'coupons' => [
            'label' => 'الكوبونات',
            'icon' => 'fa-ticket',
            'permissions' => [
                'coupons.view' => 'عرض الكوبونات وسجل الاستخدامات',
                'coupons.create' => 'إنشاء كوبونات جديدة',
                'coupons.edit' => 'تعديل الكوبونات وتفعيلها أو تعطيلها',
                'coupons.delete' => 'حذف الكوبونات',
            ],
        ],
        'loyalty' => [
            'label' => 'نقاط الولاء',
            'icon' => 'fa-coins',
            'permissions' => [
                'loyalty.view' => 'عرض نقاط الولاء وأرصدة العملاء',
                'loyalty.settings' => 'تعديل إعدادات برنامج الولاء وتفعيله أو تعطيله',
                'loyalty.points' => 'تعديل أرصدة نقاط العملاء',
            ],
        ],
        'referrals' => [
            'label' => 'برنامج الإحالة',
            'icon' => 'fa-user-plus',
            'permissions' => [
                'referrals.view' => 'عرض الإحالات والمكافآت',
                'referrals.settings' => 'تعديل إعدادات برنامج الإحالة',
            ],
        ],
        'gift_cards' => [
            'label' => 'بطاقات الهدايا',
            'icon' => 'fa-gift',
            'permissions' => [
                'gift_cards.view' => 'عرض بطاقات الهدايا والأرصدة',
                'gift_cards.settings' => 'تعديل إعدادات بطاقات الهدايا',
                'gift_cards.cards' => 'تفعيل البطاقات أو تعطيلها وتعديل أرصدتها',
            ],
        ],
        'banners' => [
            'label' => 'بانرات الصفحة الرئيسية',
            'icon' => 'fa-image',
            'permissions' => [
                'banners.view' => 'عرض البانرات',
                'banners.create' => 'إضافة بانرات جديدة',
                'banners.edit' => 'تعديل البانرات وتفعيلها أو تعطيلها',
                'banners.delete' => 'حذف البانرات',
            ],
        ],
        'pages' => [
            'label' => 'صفحات المحتوى',
            'icon' => 'fa-file-lines',
            'permissions' => [
                'pages.view' => 'عرض صفحات المحتوى',
                'pages.create' => 'إضافة صفحات محتوى جديدة',
                'pages.edit' => 'تعديل صفحات المحتوى',
                'pages.delete' => 'حذف صفحات المحتوى',
            ],
        ],
        'faqs' => [
            'label' => 'الأسئلة الشائعة',
            'icon' => 'fa-circle-question',
            'permissions' => [
                'faqs.view' => 'عرض الأسئلة الشائعة',
                'faqs.create' => 'إضافة أسئلة جديدة',
                'faqs.edit' => 'تعديل الأسئلة الشائعة',
                'faqs.delete' => 'حذف الأسئلة الشائعة',
            ],
        ],
        'messages' => [
            'label' => 'رسائل التواصل',
            'icon' => 'fa-envelope-open-text',
            'permissions' => [
                'messages.view' => 'عرض رسائل التواصل',
                'messages.read' => 'تعليم الرسائل كمقروءة',
                'messages.delete' => 'حذف رسائل التواصل',
            ],
        ],
        'seo' => [
            'label' => 'تحسين محركات البحث (SEO)',
            'icon' => 'fa-magnifying-glass-chart',
            'permissions' => [
                'seo.view' => 'عرض إعدادات تحسين محركات البحث',
                'seo.update' => 'تعديل إعدادات تحسين محركات البحث وإعادة تعيينها',
            ],
        ],
        'notifications' => [
            'label' => 'إعدادات الإشعارات (البريد وواتساب)',
            'icon' => 'fa-bell',
            'permissions' => [
                'notifications.view' => 'عرض إعدادات البريد وواتساب وقوالبهما',
                'notifications.update' => 'تعديل إعدادات الإشعارات والقوالب',
                'notifications.test' => 'إرسال اختبارات الإشعارات وإعادة إرسال الرسائل',
            ],
        ],
        'staff' => [
            'label' => 'إدارة الموظفين',
            'icon' => 'fa-user-tie',
            'permissions' => [
                'staff.view' => 'عرض الموظفين وحساباتهم',
                'staff.create' => 'إضافة موظفين جدد',
                'staff.edit' => 'تعديل بيانات الموظفين وأدوارهم وصلاحياتهم وتفعيلهم',
                'staff.delete' => 'حذف حسابات الموظفين',
            ],
        ],
        'roles' => [
            'label' => 'الأدوار والصلاحيات',
            'icon' => 'fa-user-shield',
            'permissions' => [
                'roles.view' => 'عرض الأدوار والصلاحيات',
                'roles.create' => 'إنشاء أدوار جديدة',
                'roles.edit' => 'تعديل أدوار الموظفين وصلاحياتها',
                'roles.delete' => 'حذف الأدوار غير المستخدمة',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | الصلاحيات الافتراضية لكل دور (تُستخدم كقيم مبدئية عند إنشاء جدول الأدوار)
    |--------------------------------------------------------------------------
    | المدير يحصل على كل الصلاحيات تلقائياً مهما كانت القيمة هنا.
    */
    'roles' => [
        'admin' => [],
        'orders_staff' => [
            'orders.view', 'orders.update_status', 'orders.mark_read',
        ],
        'inventory_staff' => [
            'products.view', 'products.create', 'products.edit', 'products.delete',
            'categories.view', 'categories.create', 'categories.edit', 'categories.delete',
        ],
        'content_manager' => [
            'banners.view', 'banners.create', 'banners.edit', 'banners.delete',
            'pages.view', 'pages.create', 'pages.edit', 'pages.delete',
            'faqs.view', 'faqs.create', 'faqs.edit', 'faqs.delete',
            'messages.view', 'messages.read', 'messages.delete',
            'seo.view', 'seo.update',
        ],
    ],

    'role_labels' => [
        'customer' => 'عميل',
        'admin' => 'مدير النظام',
        'orders_staff' => 'موظف طلبات',
        'inventory_staff' => 'موظف مخزون',
        'content_manager' => 'مشرف محتوى',
        'vendor' => 'بائع',
    ],

    'role_descriptions' => [
        'admin' => 'وصول كامل لجميع أقسام اللوحة، بما فيها إدارة الموظفين والأدوار والصلاحيات.',
        'orders_staff' => 'متابعة الطلبات وتحديث حالاتها وملاحظات التتبع وتعليمها كمقروءة.',
        'inventory_staff' => 'إدارة المنتجات والمخزون والتصنيفات.',
        'content_manager' => 'إدارة البانرات وصفحات المحتوى والأسئلة الشائعة ورسائل التواصل وإعدادات SEO.',
    ],

    // الأدوار الأساسية التي يظهر اسمها حتى لو لم توجد في جدول الأدوار.
    'staff_roles' => ['admin', 'orders_staff', 'inventory_staff', 'content_manager'],

    // صلاحيات محصورة بمدير النظام فقط ولا يمكن منحها لموظف أو دور مخصص.
    'admin_only_permissions' => [
        'staff.view', 'staff.create', 'staff.edit', 'staff.delete',
        'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
    ],

    /*
    |--------------------------------------------------------------------------
    | الصلاحيات القديمة (للتوافق مع البيانات المحفوظة سابقاً)
    |--------------------------------------------------------------------------
    | عند قراءة صلاحيات مخصصة قديمة تُوسَّع تلقائياً إلى الصلاحيات المفصلة.
    */
    'legacy_map' => [
        'orders.manage' => ['orders.update_status', 'orders.delete', 'orders.mark_read'],
        'products.manage' => ['products.create', 'products.edit', 'products.delete'],
        'categories.manage' => ['categories.create', 'categories.edit', 'categories.delete'],
        'shipping.manage' => ['shipping.create', 'shipping.edit', 'shipping.delete'],
        'coupons.manage' => ['coupons.create', 'coupons.edit', 'coupons.delete'],
        'loyalty.manage' => ['loyalty.settings', 'loyalty.points'],
        'referrals.manage' => ['referrals.settings'],
        'gift_cards.manage' => ['gift_cards.settings', 'gift_cards.cards'],
        'content.view' => ['banners.view', 'pages.view', 'faqs.view'],
        'content.manage' => [
            'banners.create', 'banners.edit', 'banners.delete',
            'pages.create', 'pages.edit', 'pages.delete',
            'faqs.create', 'faqs.edit', 'faqs.delete',
        ],
        'messages.manage' => ['messages.read', 'messages.delete'],
        'seo.manage' => ['seo.update'],
        'notifications.manage' => ['notifications.update', 'notifications.test'],
        'staff.manage' => ['staff.create', 'staff.edit', 'staff.delete', 'roles.view', 'roles.create', 'roles.edit', 'roles.delete'],
    ],
];
