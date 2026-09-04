<?php

namespace Modules\Attendance\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BiometricDeviceClient
{
    public function __construct(
        private ?string $baseUrl = null,
        private ?string $apiKey = null,
        private ?int $timeout = null,
    ) {
        $this->baseUrl ??= (string) config('attendance.device_api.base_url');
        $this->apiKey  ??= (string) config('attendance.device_api.key');
        $this->timeout ??= (int) config('attendance.device_api.timeout', 120);
    }

    public function logsForDay(CarbonInterface $date): array
    {
        

        return $this->logs($date, $date);
    }

    public function logs(CarbonInterface $from, CarbonInterface $to): array
    {
        if ($this->baseUrl === '' || $this->apiKey === '') {
            throw new RuntimeException('Biometric device API is not configured — set ATTENDANCE_DEVICE_API_URL and ATTENDANCE_DEVICE_API_KEY.');
        }

        $response = Http::timeout($this->timeout)
            ->retry(2, 2000, throw: false)
            ->acceptJson()
            ->get(rtrim($this->baseUrl, '/').'/api/v2/WebAPI/GetDeviceLogs', [
                'APIKey'   => $this->apiKey,
                'FromDate' => $from->format('Y-m-d'),
                'ToDate'   => $to->format('Y-m-d'),
            ]);

        if ($response->failed()) {
            throw new RuntimeException("Biometric API request failed with HTTP {$response->status()}.");
        }

        $body = $response->json();

        if (is_string($body)) {
            throw new RuntimeException("Biometric API returned an error: {$body}");
        }

        if (! is_array($body)) {
            throw new RuntimeException('Biometric API returned an unexpected body (expected a JSON array).');
        }

        $logs = [];

        foreach ($body as $row) {
            $log = $this->normalise($row);

            if ($log !== null) {
                $logs[] = $log;
            }
        }

        return $logs;
    }

    private function normalise($row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $code = trim((string) ($row['EmployeeCode'] ?? ''));
        $logDate = trim((string) ($row['LogDate'] ?? ''));

        if ($code === '' || $logDate === '') {
            return null;
        }

        return [
            'biometric_id' => $code,
            'punched_at'   => $logDate,
            'device_id'    => trim((string) ($row['SerialNumber'] ?? '')) ?: null,
            'direction'    => trim((string) ($row['PunchDirection'] ?? '')) ?: null,
        ];
    }
}
