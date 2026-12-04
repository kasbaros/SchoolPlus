<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
  use CreatesApplication, RefreshDatabase;

  /**
   * Set up actions for all tests.
   */
  protected function setUp(): void
  {
    parent::setUp();

    // Ensure the database is refreshed before each test run
    $this->artisan('migrate');
  }
}
