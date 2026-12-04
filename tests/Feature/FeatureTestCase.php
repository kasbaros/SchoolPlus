<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

abstract class FeatureTestCase extends TestCase
{
  use RefreshDatabase, WithFaker;

  protected $user;

  /**
   * Set up the default feature test environment.
   */
  protected function setUp(): void
  {
    parent::setUp();

    // Create a default user for authentication in feature tests
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
  }
}
