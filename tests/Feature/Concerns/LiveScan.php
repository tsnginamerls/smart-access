<?php

namespace Tests\Feature\Concerns;

use Illuminate\Http\UploadedFile;

/**
 * What a passed live face scan (resources/js/face-scan.js) posts with the
 * registration form: the status, one photo per random step, the summary and
 * the Data Privacy consent. Spread it into a registration payload.
 */
final class LiveScan
{
    public static function fields(array $result = []): array
    {
        return [
            'liveness_status' => 'passed',
            'liveness_frames' => [
                UploadedFile::fake()->image('liveness-blink.jpg', 480, 360),
                UploadedFile::fake()->image('liveness-left.jpg', 480, 360),
            ],
            'liveness_result' => json_encode($result + [
                'method' => 'live',
                'steps' => ['blink', 'left'],
                'passed' => ['blink', 'left'],
                'step_ms' => ['blink' => 1800, 'left' => 2400],
                'issues' => ['closer' => 3],
                'mirrored' => false,
                'total_ms' => 14000,
                'model' => 'face-api 1.7.15 (tiny face detector, 68 landmarks, expressions)',
                'client' => 'Mozilla/5.0 (Linux; Android 13) Chrome/129',
                'consent' => true,
            ]),
            'face_scan_consent' => '1',
        ];
    }
}
