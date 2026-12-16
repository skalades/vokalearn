<?php

return [
    'name' => env('APP_NAME', 'VokaLearn'),
    'tagline' => 'LMS SMK Terpadu',

    'roles' => [
        'super-admin' => 'Super Admin',
        'admin-sekolah' => 'Admin Sekolah',
        'kepala-sekolah' => 'Kepala Sekolah',
        'kepala-jurusan' => 'Kepala Jurusan',
        'wali-kelas' => 'Wali Kelas',
        'guru-piket' => 'Guru Piket / BK',
        'guru-mapel' => 'Guru Mapel',
        'siswa' => 'Siswa',
        'orang-tua' => 'Orang Tua / Wali',
    ],

    'default_school_settings' => [
        'checkin_start' => '06:00',
        'checkin_late' => '07:15',
        'alfa_cutoff' => '09:00',
        'checkout_start' => '15:00',
        'checkout_end' => '18:00',
        'geofence_enabled' => '1',
        'face_recognition_enabled' => '0',
        'school_days' => '6',
        'default_kktp' => '75',
    ],

    'default_grading_weights' => [
        'formative' => 25,
        'summative' => 30,
        'pts' => 15,
        'pas' => 20,
        'attendance' => 10,
    ],

    'grading_weight_presets' => [
        'kurikulum_merdeka' => [
            'label' => 'Kurikulum Merdeka SMK',
            'weights' => [
                'formative' => 40,
                'summative' => 30,
                'pts' => 0,
                'pas' => 30,
                'attendance' => 0,
            ],
        ],
        'standar' => [
            'label' => 'Standar (ASTS + ASAS + Absen)',
            'weights' => [
                'formative' => 25,
                'summative' => 30,
                'pts' => 15,
                'pas' => 20,
                'attendance' => 10,
            ],
        ],
    ],

    'exam_types' => [
        'kuis' => 'Kuis / Sumatif',
        'asts' => 'ASTS',
        'asas' => 'ASAS',
        'ukk' => 'UKK',
        'remedial' => 'Remedial',
        'pts' => 'PTS / ASTS',
        'pas' => 'PAS / ASAS',
    ],

    'p5_predicates' => [
        'MB' => 'Mulai Berkembang',
        'SB' => 'Sedang Berkembang',
        'BSH' => 'Berkembang Sesuai Harapan',
        'SAB' => 'Sangat Berkembang',
    ],

    'whatsapp' => [
        'enabled' => env('WHATSAPP_GATEWAY_ENABLED', true),
        'provider' => env('WHATSAPP_GATEWAY_PROVIDER', 'log'),
        'url' => env('WHATSAPP_GATEWAY_URL', ''),
        'token' => env('WHATSAPP_GATEWAY_TOKEN', ''),
    ],

    'vokatrack' => [
        'api_url' => env('VOKATRACK_API_URL', ''),
        'api_token' => env('VOKATRACK_API_TOKEN', ''),
        'webhook_secret' => env('VOKATRACK_WEBHOOK_SECRET', ''),
        'sso_secret' => env('VOKATRACK_SSO_SECRET', env('VOKATRACK_WEBHOOK_SECRET', '')),
    ],

    'face_recognition' => [
        'sidecar_url' => env('FACE_RECOGNITION_SIDECAR_URL', ''),
        'min_match_score' => (float) env('FACE_RECOGNITION_MIN_SCORE', 70),
    ],
];
