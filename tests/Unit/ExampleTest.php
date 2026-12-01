<?php

test('example', function () {
    expect(true)->toBeTrue();
});

test('Hikvision access events are normalized', function () {
    require_once dirname(__DIR__, 2) . '/app/Device.php';

    $device = new Device([
        'ip' => '192.168.10.200',
        'port' => 80,
        'username' => 'admin',
        'password' => 'test',
    ]);

    $record = $device->normalizeEvent([
        'employeeNoString' => '1001',
        'time' => '2026-12-01T09:15:30+08:00',
    ]);

    expect($record)->toBe([
        'employee_code' => '1001',
        'punch_time' => '2026-12-01 09:15:30',
    ]);
});
