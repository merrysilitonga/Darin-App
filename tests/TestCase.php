<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Verifikasi geser kepingan dimatikan di tes umum;
        // diuji khusus di CaptchaGeserTest.
        config(['services.captcha_geser.enabled' => false]);
    }
}
