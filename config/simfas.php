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

    'integrations' => [
        'whatsapp' => [
            'label' => 'WhatsApp (Fonnte)',
            'fields' => [
                'token' => [
                    'label' => 'Token Device Fonnte',
                    'secret' => true,
                    'rules' => ['string', 'max:255'],
                ],
            ],
        ],

        'google-calendar' => [
            'label' => 'Google Calendar',
            'fields' => [
                'calendar_id' => [
                    'label' => 'Calendar ID',
                    'secret' => false,
                    'rules' => ['string', 'max:255'],
                ],
                'timezone' => [
                    'label' => 'Timezone',
                    'secret' => false,
                    'default' => 'Asia/Jakarta',
                    'rules' => ['string', 'timezone'],
                ],
                'service_account_json' => [
                    'label' => 'Isi file JSON Service Account',
                    'secret' => true,
                    'textarea' => true,
                    'rules' => ['string'],
                ],
            ],
        ],

        'email' => [
            'label' => 'Email (Brevo API)',
            'fields' => [
                'api_key' => [
                    'label' => 'API Key Brevo',
                    'secret' => true,
                    'rules' => ['string', 'max:500'],
                ],
                'sender_email' => [
                    'label' => 'Email Pengirim (sudah diverifikasi di Brevo)',
                    'secret' => false,
                    'rules' => ['email', 'max:255'],
                ],
                'sender_name' => [
                    'label' => 'Nama Pengirim',
                    'secret' => false,
                    'default' => 'SIMFAS',
                    'rules' => ['string', 'max:100'],
                ],
            ],
        ],
    ],
];
