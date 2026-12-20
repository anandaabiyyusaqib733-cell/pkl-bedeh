<?php

return [
    'admin' => [
        'label' => 'Administrator',
        'home' => 'admin.dashboard',
        'sections' => [
            ['label' => 'Dashboard', 'items' => [
                ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => ['admin.dashboard'], 'icon' => 'home'],
            ]],
            ['label' => 'Aktivitas PKL', 'items' => [
                ['label' => 'Laporan PKL', 'route' => 'admin.reports.index', 'active' => ['admin.reports.*'], 'icon' => 'academic'],
                ['label' => 'Presensi', 'route' => 'monitoring.attendance.index', 'active' => ['monitoring.attendance.*'], 'icon' => 'clock'],
                ['label' => 'Jurnal PKL', 'route' => 'monitoring.journals.index', 'active' => ['monitoring.journals.*'], 'icon' => 'edit'],
                ['label' => 'Hasil Kritik & Saran', 'route' => 'admin.feedback.index', 'active' => ['admin.feedback.*'], 'icon' => 'chat'],
            ]],
            ['label' => 'Data Master', 'items' => [
                ['label' => 'Data Master', 'route' => 'students.index', 'active' => ['students.*', 'admin.students.*', 'companies.*', 'school-advisors.*', 'classes.*', 'placements.*'], 'icon' => 'grid'],
            ]],
            ['label' => 'Pengelolaan Akun', 'items' => [
                ['label' => 'Manajemen Akun', 'route' => 'admin.activations.index', 'active' => ['admin.activations.*', 'admin.users.*'], 'icon' => 'key'],
            ]],
        ],
        'domains' => [
            [
                'label' => 'Presensi',
                'routes' => ['monitoring.attendance.*'],
                'tabs' => [
                    ['label' => 'Rekap Presensi', 'route' => 'monitoring.attendance.index', 'active' => ['monitoring.attendance.index', 'monitoring.attendance.show', 'monitoring.attendance.audit']],
                    ['label' => 'Koreksi Presensi', 'route' => 'monitoring.attendance.corrections.index', 'active' => ['monitoring.attendance.corrections.*']],
                ],
            ],
            [
                'label' => 'Jurnal PKL',
                'routes' => ['monitoring.journals.*'],
                'tabs' => [
                    ['label' => 'Monitoring Jurnal', 'route' => 'monitoring.journals.index', 'active' => ['monitoring.journals.*']],
                ],
            ],
            [
                'label' => 'Data Master',
                'routes' => ['students.*', 'admin.students.*', 'companies.*', 'school-advisors.*', 'classes.*', 'placements.*'],
                'tabs' => [
                    ['label' => 'Siswa', 'route' => 'students.index', 'active' => ['students.*', 'admin.students.*']],
                    ['label' => 'Perusahaan', 'route' => 'companies.index', 'active' => ['companies.*']],
                    ['label' => 'Guru Pembimbing', 'route' => 'school-advisors.index', 'active' => ['school-advisors.*']],
                    ['label' => 'Kelas', 'route' => 'classes.index', 'active' => ['classes.*']],
                    ['label' => 'Penempatan', 'route' => 'placements.index', 'active' => ['placements.*']],
                ],
            ],
            [
                'label' => 'Manajemen Akun',
                'routes' => ['admin.activations.*', 'admin.users.*'],
                'tabs' => [
                    ['label' => 'Aktivasi Akun', 'route' => 'admin.activations.index', 'active' => ['admin.activations.*']],
                    ['label' => 'Akun Staf', 'route' => 'admin.users.index', 'active' => ['admin.users.*']],
                ],
            ],
            [
                'label' => 'Laporan PKL',
                'routes' => ['admin.reports.*'],
                'tabs' => [
                    ['label' => 'Laporan Individu', 'route' => 'admin.reports.individual.index', 'active' => ['admin.reports.index', 'admin.reports.individual.*'], 'preserve_query' => true],
                    ['label' => 'Rekapitulasi', 'route' => 'admin.reports.recap.index', 'active' => ['admin.reports.recap.*'], 'preserve_query' => true],
                ],
            ],
        ],
    ],

    'wali' => [
        'label' => 'Wali Kelas',
        'home' => 'homeroom.students.index',
        'sections' => [
            ['label' => 'Kelas', 'items' => [
                ['label' => 'Siswa binaan', 'route' => 'homeroom.students.index', 'active' => ['homeroom.students.*', 'students.show'], 'icon' => 'users'],
            ]],
            ['label' => 'Monitoring', 'items' => [
                ['label' => 'Monitoring presensi', 'route' => 'monitoring.attendance.index', 'active' => ['monitoring.attendance.index', 'monitoring.attendance.show'], 'icon' => 'clock'],
                ['label' => 'Monitoring Jurnal', 'route' => 'monitoring.journals.index', 'active' => ['monitoring.journals.*'], 'icon' => 'edit'],
                ['label' => 'Koreksi presensi', 'route' => 'monitoring.attendance.corrections.index', 'active' => ['monitoring.attendance.corrections.*'], 'icon' => 'edit'],
            ]],
        ],
    ],

    'siswa' => [
        'label' => 'Siswa',
        'home' => 'student.dashboard',
        'sections' => [
            ['label' => 'Portal', 'items' => [
                ['label' => 'Dashboard', 'route' => 'student.dashboard', 'active' => ['student.dashboard'], 'icon' => 'home'],
                ['label' => 'Profil saya', 'route' => 'student.profile', 'active' => ['student.profile'], 'icon' => 'user'],
                ['label' => 'Informasi PKL', 'route' => 'student.pkl', 'active' => ['student.pkl'], 'icon' => 'briefcase'],
            ]],
            ['label' => 'Aktivitas', 'items' => [
                [
                    'label' => 'Presensi & Koreksi',
                    'icon' => 'clock',
                    'id' => 'student-attendance-corrections',
                    'children' => [
                        ['label' => 'Presensi', 'route' => 'student.attendance.index', 'active' => ['student.attendance.index', 'student.attendance.audit']],
                        ['label' => 'Permintaan Koreksi', 'route' => 'student.attendance.corrections.index', 'active' => ['student.attendance.corrections.*']],
                    ],
                ],
                ['label' => 'Jurnal', 'route' => 'student.journals.index', 'active' => ['student.journals.*'], 'icon' => 'book-open'],
                ['label' => 'Kritik & Saran', 'route' => 'student.feedback.index', 'active' => ['student.feedback.*'], 'icon' => 'chat'],
            ]],
        ],
    ],
];
