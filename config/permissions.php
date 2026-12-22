<?php

return [
    /*
    |--------------------------------------------------------------------------
    | مجموعات الصلاحيات
    |--------------------------------------------------------------------------
    | كل مجموعة تظهر كقسم في نموذج الموظف، وكل صلاحية لها مفتاح ثابت ونص عربي.
    */
    'groups' => [
        'orders' => [
            'label' => 'الطلبات والتقارير',
            'icon' => 'fa-shopping-bag',
            'permissions' => [
                'orders.view' => 'عرض الطلبات وتفاصيلها',
                'orders.manage' => 'تحديث حالة الطلبات وإدارتها',
                'reports.view' => 'عرض التقارير وتصديرها',
                'activity.view' => 'عرض سجل النشاطات',
            ],
        ],
        'catalog' => [
            'label' => 'المنتجات والمخزون',
            'icon' => 'fa-box-open',
            'permissions' => [
                'products.view' => 'عرض المنتجات',
                'products.manage' => 'إضافة وتعديل وحذف المنتجات والمخزون',
                'categories.view' => 'عرض التصنيفات',
                'categories.manage' => 'إضافة وتعديل وحذف التصنيفات',
                'shipping.view' => 'عرض أسعار التوصيل',
                'shipping.manage' => 'إدارة أسعار التوصيل',
            ],
        ],
        'marketing' => [
            'label' => 'التسويق والعروض',
            'icon' => 'fa-bullhorn',
            'permissions' => [
                'coupons.view' => 'عرض الكوبونات وسجل الاستخدامات',
                'coupons.manage' => 'إنشاء وتعديل وتعطيل الكوبونات',
                'loyalty.view' => 'عرض نقاط الولاء وأرصدة العملاء',
                'loyalty.manage' => 'إدارة إعدادات الولاء وتعديل النقاط',
                'referrals.view' => 'عرض برنامج الإحالة',
                'referrals.manage' => 'إدارة إعدادات برنامج الإحالة',
                'gift_cards.view' => 'عرض بطاقات الهدايا',
                'gift_cards.manage' => 'إدارة إعدادات بطاقات الهدايا وأرصدتها',
            ],
        ],
        'content' => [
            'label' => 'المحتوى والتواصل',
            'icon' => 'fa-file-lines',
            'permissions' => [
                'content.view' => 'عرض البانرات والصفحات والأسئلة الشائعة',
                'content.manage' => 'إدارة البانرات والصفحات والأسئلة الشائعة',
                'messages.view' => 'عرض رسائل التواصل',
                'messages.manage' => 'الرد على رسائل التواصل وحذفها',
                'seo.view' => 'عرض إعدادات تحسين محركات البحث',
                'seo.manage' => 'تعديل إعدادات تحسين محركات البحث',
            ],
        ],
        'settings' => [
            'label' => 'الإشعارات',
            'icon' => 'fa-bell',
            'permissions' => [
                'notifications.view' => 'عرض إعدادات البريد وواتساب وقوالبهما',
                'notifications.manage' => 'تعديل إعدادات الإشعارات وإرسال تجارب',
            ],
        ],
        'administration' => [
            'label' => 'إدارة الموظفين',
            'icon' => 'fa-user-shield',
            'permissions' => [
                'staff.view' => 'عرض الموظفين وأدوارهم',
                'staff.manage' => 'إضافة الموظفين وتعديل أدوارهم وصلاحياتهم',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | الأدوار الافتراضية
    |--------------------------------------------------------------------------
    | المدير يحصل على كل الصلاحيات تلقائياً مهما كانت القيمة هنا.
    */
    'roles' => [
        'admin' => [
            'orders.view', 'orders.manage', 'reports.view', 'activity.view',
            'products.view', 'products.manage', 'categories.view', 'categories.manage',
            'shipping.view', 'shipping.manage',
            'coupons.view', 'coupons.manage', 'loyalty.view', 'loyalty.manage',
            'referrals.view', 'referrals.manage', 'gift_cards.view', 'gift_cards.manage',
            'content.view', 'content.manage', 'messages.view', 'messages.manage',
            'seo.view', 'seo.manage', 'notifications.view', 'notifications.manage',
            'staff.view', 'staff.manage',
        ],
        'orders_staff' => [
            'orders.view', 'orders.manage',
        ],
        'inventory_staff' => [
            'products.view', 'products.manage', 'categories.view', 'categories.manage',
        ],
        'content_manager' => [
            'content.view', 'content.manage',
            'messages.view', 'messages.manage',
            'seo.view', 'seo.manage',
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
        'admin' => 'وصول كامل لجميع أقسام اللوحة، بما فيها إدارة الموظفين والصلاحيات.',
        'orders_staff' => 'متابعة الطلبات وتحديث حالاتها وإضافة ملاحظات التتبع.',
        'inventory_staff' => 'إدارة المنتجات والمخزون والتصنيفات.',
        'content_manager' => 'إدارة البانرات وصفحات المحتوى والأسئلة الشائعة ورسائل التواصل وSEO.',
    ],

    // الأدوار التي تظهر في إدارة الموظفين (كل من ليس عميلاً عادياً).
    'staff_roles' => ['admin', 'orders_staff', 'inventory_staff', 'content_manager'],

    // صلاحيات محصورة بمدير النظام فقط ولا يمكن منحها لموظف.
    'admin_only_permissions' => ['staff.view', 'staff.manage'],
];
