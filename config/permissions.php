<?php

return [
    'superadmin' => ['*'],
    'admin' => ['dashboard.view-admin', 'attendance.edit', 'attendance.view', 'qr.generate', 'permits.manage', 'scan'],
    'kepsek' => ['dashboard.view-admin', 'attendance.view'],
    'scanner' => ['scan'],
    'guru' => ['teacher.access', 'attendance.edit', 'attendance.view'],
];
