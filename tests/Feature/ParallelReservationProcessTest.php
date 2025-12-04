<?php

namespace Tests\Feature;

use App\Services\TicketGateway\Providers\LeadbookProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ParallelReservationProcessTest extends TestCase
{
    protected string $counterFile;
    protected string $resultsDir;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->counterFile = sys_get_temp_dir() . '/ticket_gateway_call_count';
        $this->resultsDir = sys_get_temp_dir() . '/ticket_gateway_results';

        if (file_exists($this->counterFile)) {
            @unlink($this->counterFile);
        }

        if (is_dir($this->resultsDir)) {
            array_map('unlink', glob($this->resultsDir . '/*'));
        } else {
            mkdir($this->resultsDir, 0777, true);
        }
    }

    public function test_parallel_reservations_one_wins_another_fails_process_level()
    {
        if (!function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl extension is required for process-level concurrency tests.');
        }

        // Setup HTTP fake that uses a filesystem counter to coordinate calls across processes
        Http::fake(function ($request) {
            $url = (string)$request->url();

            // Ensure shows and events endpoints return data
            if (str_ends_with($url, '/shows')) {
                return Http::response(['response' => [ ['id' => 1, 'name' => 'Show #1'] ]], 200);
            }

            if (str_ends_with($url, '/shows/1/events')) {
                return Http::response(['response' => [ ['id' => 46, 'showId' => 1, 'date' => '2025-12-03 12:00:00'] ]], 200);
            }

            if (str_ends_with($url, '/events/46/reserve')) {
                $counterFile = sys_get_temp_dir() . '/ticket_gateway_call_count';

                $fh = fopen($counterFile, 'c+');
                if ($fh === false) {
                    return Http::response('', 500);
                }

                // acquire exclusive lock
                flock($fh, LOCK_EX);
                $contents = stream_get_contents($fh);
                $count = (int)trim($contents);
                $count++;

                // reset file and write new count
                ftruncate($fh, 0);
                rewind($fh);
                fwrite($fh, (string)$count);
                fflush($fh);
                // release lock
                flock($fh, LOCK_UN);
                fclose($fh);

                if ($count === 1) {
                    return Http::response(['response' => ['success' => true, 'reservation_id' => 'proc1']], 200);
                }

                return Http::response(['error' => 'already reserved'], 409);
            }

            return Http::response('', 404);
        });

        $provider = $this->app->make(LeadbookProvider::class);

        // Populate cache before concurrent operations
        $this->assertNotEmpty($provider->getShows());
        $this->assertNotEmpty($provider->getShowEvents(1));

        $this->assertTrue(Cache::has('ticketgateway:shows'));
        $this->assertTrue(Cache::has('ticketgateway:show:1:events'));

        $pids = [];
        $children = 2;

        for ($i = 0; $i < $children; $i++) {
            $pid = pcntl_fork();
            if ($pid == -1) {
                $this->fail('Failed to fork process');
            }

            if ($pid === 0) {
                // Child process: perform reservation and write result to file
                try {
                    $prov = app(LeadbookProvider::class);
                    $res = $prov->reservePlaces(46, 'User' . $i, [1]);
                    $out = ['success' => true, 'result' => $res];
                } catch (\Throwable $e) {
                    $out = ['success' => false, 'message' => $e->getMessage(), 'class' => get_class($e)];
                }

                $filename = $this->resultsDir . '/result_' . $i . '.json';
                file_put_contents($filename, json_encode($out));
                // Child must exit to avoid running test code
                exit(0);
            }

            $pids[] = $pid;
        }

        // Parent: wait for children
        foreach ($pids as $pid) {
            pcntl_waitpid($pid, $status);
        }

        // Read result files
        $results = [];
        for ($i = 0; $i < $children; $i++) {
            $filename = $this->resultsDir . '/result_' . $i . '.json';
            $this->assertFileExists($filename, "Result file for child {$i} not found");
            $results[] = json_decode(file_get_contents($filename), true);
        }

        // One should succeed, one should fail
        $successCount = 0;
        $failCount = 0;
        foreach ($results as $r) {
            if (!empty($r['success'])) {
                $successCount++;
            } else {
                $failCount++;
                $this->assertArrayHasKey('class', $r);
                $this->assertStringContainsString('GatewayException', $r['class']);
            }
        }

        $this->assertEquals(1, $successCount);
        $this->assertEquals(1, $failCount);
    }
}

