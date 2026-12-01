<?php

require_once __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;

class Device
{
    private ?Client $client = null;
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function connect($ip = null, $port = null)
    {
        $ip = $ip ?? $this->config['ip'];
        $port = $port ?? ($this->config['port'] ?? 80);
        $scheme = $this->config['protocol'] ?? 'http';

        $this->client = new Client([
            'base_uri' => "{$scheme}://{$ip}:{$port}",
            'timeout' => $this->config['timeout'] ?? 30,
            'auth' => [
                $this->config['username'] ?? 'admin',
                $this->config['password'] ?? '',
                'digest'
            ],
            'verify' => $this->config['verify_ssl'] ?? false,
        ]);

        $response = $this->client->get('/ISAPI/System/deviceInfo');
        $data = json_decode((string) $response->getBody(), true);

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new Exception('Cannot connect to Hikvision device');
        }

        return $data !== null || $response->getStatusCode() === 200;
    }

    public function getLogs($lastSyncTime = null)
    {
        if (!$this->client) {
            throw new Exception('Hikvision device is not connected');
        }

        $startTime = $lastSyncTime
            ? date('Y-m-d\TH:i:s', strtotime($lastSyncTime))
            : date('Y-m-d\TH:i:s', strtotime('-24 hours'));

        $endTime = date('Y-m-d\TH:i:s');
        $searchId = 'attendance-' . str_replace('.', '-', uniqid('', true));
        $position = 0;
        $logs = [];

        do {
            $response = $this->client->post('/ISAPI/AccessControl/AcsEvent?format=json', [
                'json' => [
                    'AcsEventCond' => [
                        'searchID' => $searchId,
                        'searchResultPosition' => $position,
                        'maxResults' => 100,
                        'major' => 0,
                        'minor' => 0,
                        'startTime' => $startTime,
                        'endTime' => $endTime,
                    ]
                ],
            ]);

            $payload = json_decode((string) $response->getBody(), true);
            $events = $payload['AcsEvent']['InfoList'] ?? [];

            foreach ($events as $event) {
                $normalized = $this->normalizeEvent($event);

                if (
                    $normalized &&
                    (!$lastSyncTime || strtotime($normalized['punch_time']) > strtotime($lastSyncTime))
                ) {
                    $logs[] = $normalized;
                }
            }

            $numMatches = (int) ($payload['AcsEvent']['totalMatches'] ?? count($events));
            $position += count($events);
        } while (count($events) > 0 && $position < $numMatches);

        $unique = [];
        foreach ($logs as $log) {
            $key = $log['employee_code'] . '|' . $log['punch_time'];
            $unique[$key] = $log;
        }

        $logs = array_values($unique);
        usort($logs, function ($a, $b) {
            return strtotime($a['punch_time']) <=> strtotime($b['punch_time']);
        });

        return $logs;
    }

    public function normalizeEvent(array $event): ?array
    {
        $employeeCode = $event['employeeNoString']
            ?? $event['employeeNo']
            ?? $event['employeeNo1']
            ?? null;

        $punchTime = $event['time']
            ?? $event['eventTime']
            ?? $event['dateTime']
            ?? null;

        if (!$employeeCode || !$punchTime) {
            return null;
        }

        $punchTime = str_replace('T', ' ', $punchTime);
        $punchTime = preg_replace('/([+-]\d{2}:?\d{2}|Z)$/', '', $punchTime);

        return [
            'employee_code' => (string) $employeeCode,
            'punch_time' => trim($punchTime),
        ];
    }

    public function disconnect()
    {
        $this->client = null;
    }
}
