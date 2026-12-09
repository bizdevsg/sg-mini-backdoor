<?php

namespace Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private ?string $activityLogPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        // System Logs ditulis ke file; arahkan ke folder sementara per tes agar tidak mengotori storage/.
        $this->activityLogPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sg-activity-'.bin2hex(random_bytes(6));
        config(['logging.activity_path' => $this->activityLogPath]);
    }

    protected function tearDown(): void
    {
        if ($this->activityLogPath !== null) {
            (new Filesystem)->deleteDirectory($this->activityLogPath);
        }

        parent::tearDown();
    }
}
