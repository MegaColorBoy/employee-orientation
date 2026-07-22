<?php

return [
    'common' => [
        'thanks' => 'مع التحية،',
    ],
    'invitation' => [
        'subject' => 'دعوتك إلى برنامج التعريف',
        'heading' => 'مرحباً :name',
        'introduction' => 'تمت دعوتك إلى :application.',
        'fields' => [
            'role' => 'الدور',
            'department' => 'الإدارة',
            'programme' => 'البرنامج الحالي',
            'deadline' => 'الموعد النهائي للتقديم',
        ],
        'setup_instructions' => 'استخدم الزر أدناه لاختيار كلمة المرور المحلية. تنتهي صلاحية هذا الرابط خلال :minutes دقيقة.',
        'login_instructions' => 'بعد تعيين كلمة المرور، سجل الدخول من خلال :url.',
        'support' => 'إذا احتجت إلى مساعدة، فتواصل مع :name عبر :email.',
        'actions' => [
            'set_password' => 'تعيين كلمة المرور',
        ],
    ],
    'invitation_admin' => [
        'subject' => 'تمت إضافة دعوة المستخدم إلى قائمة الانتظار',
        'heading_queued' => 'تمت إضافة الدعوة إلى قائمة الانتظار',
        'heading_requeued' => 'تمت إعادة إضافة الدعوة إلى قائمة الانتظار',
        'greeting' => 'مرحباً :name،',
        'confirmation' => 'تمت إضافة دعوة :name (:email) إلى قائمة الانتظار بنجاح.',
        'fields' => [
            'role' => 'الدور',
            'queued_at' => 'وقت الإضافة',
        ],
        'security_notice' => 'لا تتضمن رسالة التأكيد هذه رابط إعداد كلمة مرور المستخدم حفاظاً على الأمان.',
    ],
    'submission' => [
        'subject' => 'تم تقديم جلسة تعريف',
        'heading' => 'تم تقديم جلسة تعريف',
        'greeting' => 'مرحباً :name،',
        'introduction' => 'قدمت إحدى الإدارات جلسة التعريف الخاصة بها للمراجعة.',
        'fields' => [
            'programme' => 'البرنامج',
            'department' => 'الإدارة',
            'presenter' => 'مقدم الجلسة',
            'submitter' => 'تم التقديم بواسطة',
            'submitted_at' => 'تاريخ التقديم',
        ],
        'actions' => [
            'view_session' => 'عرض الجلسة',
        ],
        'closing' => 'افتح سجل الجلسة لمراجعة التقديم كاملاً.',
    ],
];
