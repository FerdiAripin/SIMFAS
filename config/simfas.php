<?php

return [
    'roles' => [
        'super_admin',
        'admin_sarpras',
        'petugas_ruangan',
        'petugas_inventaris',
        'peminjam',
    ],

    'staff_roles' => [
        'super_admin',
        'admin_sarpras',
        'petugas_ruangan',
        'petugas_inventaris',
    ],

    'core_permissions' => [
        'users.manage',
        'roles.manage',
        'integrations.manage',
        'activity-log.view',
    ],
];
