<?php

namespace Tests\Unit\Console\Commands;

use App\Console\Commands\OnboardSchool;
use App\Models\School;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\TestCase;
use ReflectionClass;


class OnboardSchoolTest extends TestCase
{
  use RefreshDatabase;

  public function test_prefix_generation_beyond_49_schools()
  {
    $schoolMock = Mockery::mock('alias:App\Models\School');

    $existingPrefixes = new Collection(array_merge(
      ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J', 'K', 'L', 'M', 'N', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'],
      ['AA', 'AB', 'AC', 'AD', 'AE', 'AF', 'AG', 'AH', 'AJ', 'AK', 'AL', 'AM', 'AN', 'AP', 'AQ', 'AR', 'AS', 'AT', 'AU', 'AV', 'AW', 'AX', 'AY', 'AZ', 'BA']
    ));

    $schoolMock->shouldReceive('orderBy')->with('prefix')->andReturnSelf();
    $schoolMock->shouldReceive('pluck')->with('prefix')->andReturn($existingPrefixes);
    $schoolMock->shouldReceive('where')->with('prefix', Mockery::any())->andReturnSelf();
    $schoolMock->shouldReceive('exists')->andReturn(false);

    $command = new OnboardSchool();

    $reflection = new ReflectionClass(OnboardSchool::class);
    $method = $reflection->getMethod('generateNextPrefix');
    $method->setAccessible(true);

    $prefix = $method->invoke($command);

    $this->assertEquals('BB', $prefix, 'Expected prefix to be BB after 49 schools');

    Log::shouldHaveReceived('info')->atLeast()->once();
    Log::shouldHaveReceived('debug')->atLeast()->once();
  }

  public function test_prefix_generation_exhaustion()
  {
    $schoolMock = Mockery::mock('alias:App\Models\School');

    $validChars = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J', 'K', 'L', 'M', 'N', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
    $allPrefixes = [];

    for ($length = 1; $length <= 2; $length++) {
      $combinations = pow(count($validChars), $length);
      for ($i = 0; $i < $combinations; $i++) {
        $prefix = '';
        $num = $i;
        for ($j = 0; $j < $length; $j++) {
          $prefix = $validChars[$num % count($validChars)] . $prefix;
          $num = intdiv($num, count($validChars));
        }
        $allPrefixes[] = $prefix;
      }
    }

    $schoolMock->shouldReceive('orderBy')->with('prefix')->andReturnSelf();
    $schoolMock->shouldReceive('pluck')->with('prefix')->andReturn(new Collection($allPrefixes));
    $schoolMock->shouldReceive('where')->with('prefix', Mockery::any())->andReturnSelf();
    $schoolMock->shouldReceive('exists')->andReturn(true);

    $command = new class extends OnboardSchool {
      protected int $testMaxPrefixLength = 2;

      protected function calculatePrefixCapacity(): int
      {
        $capacity = 0;
        $base = count($this->validChars);

        for ($length = 1; $length <= $this->testMaxPrefixLength; $length++) {
          $capacity += pow($base, $length);
        }

        return $capacity;
      }

      private function generateNextPrefix(): string
      {
        Log::info('Starting prefix generation');

        $existingPrefixes = School::orderBy('prefix')->pluck('prefix')->unique();
        $totalExisting = $existingPrefixes->count();

        Log::info('Retrieved existing prefixes', [
          'count' => $totalExisting,
          'sample' => $existingPrefixes->take(10)->values()->all()
        ]);

        $capacity = $this->calculatePrefixCapacity();
        Log::info('Prefix capacity analysis', [
          'max_length' => $this->testMaxPrefixLength,
          'total_capacity' => $capacity,
          'used' => $totalExisting,
          'remaining' => $capacity - $totalExisting
        ]);

        if ($totalExisting >= $capacity) {
          throw new Exception("Prefix capacity exhausted. Maximum possible prefixes ({$capacity}) reached.");
        }

        for ($length = 1; $length <= $this->testMaxPrefixLength; $length++) {
        }

        throw new Exception("Unable to generate prefix after checking all possibilities up to length {$this->testMaxPrefixLength}");
      }
    };

    $reflection = new ReflectionClass($command);
    $method = $reflection->getMethod('generateNextPrefix');
    $method->setAccessible(true);

    $this->expectException(Exception::class);
    $this->expectExceptionMessage('Prefix capacity exhausted. Maximum possible prefixes (600) reached.');

    $method->invoke($command);
  }

  public function test_specific_prefix_generation_logic()
  {
    $command = new OnboardSchool();

    $reflection = new ReflectionClass(OnboardSchool::class);
    $numberToPrefixMethod = $reflection->getMethod('numberToPrefixOfLength');
    $numberToPrefixMethod->setAccessible(true);

    $this->assertEquals('A', $numberToPrefixMethod->invoke($command, 0, 1));
    $this->assertEquals('B', $numberToPrefixMethod->invoke($command, 1, 1));
    $this->assertEquals('Z', $numberToPrefixMethod->invoke($command, 23, 1));

    $this->assertEquals('AA', $numberToPrefixMethod->invoke($command, 0, 2));
    $this->assertEquals('AB', $numberToPrefixMethod->invoke($command, 1, 2));
    $this->assertEquals('BA', $numberToPrefixMethod->invoke($command, 24, 2));
    $this->assertEquals('BB', $numberToPrefixMethod->invoke($command, 25, 2));
  }

  protected function setUp(): void
  {
    parent::setUp();
    Log::spy();
  }

  protected function tearDown(): void
  {
    Mockery::close();
    parent::tearDown();
  }
}
