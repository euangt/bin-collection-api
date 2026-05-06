<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Log;
use Exception;

class CouncilScraperService
{
    public function getBinData(string $councilName, string $uprn): array
    {
        $pythonPath = base_path('resources/python/venv/bin/python3');
        $command = "{$pythonPath} -m uk_bin_collection.uk_bin_collection.collect {$councilName} {$uprn}";

        try {
            $result = Process::timeout(60)->run($command);

            if ($result->successful()) {
                $output = $result->output();
                return json_decode($output, true) ?? ['error' => 'Invalid JSON returned from scraper'];
            }

            // 4. Handle Scraper Errors (e.g., Council website down)
            Log::error("Scraper failed for {$councilName}", [
                'error' => $result->errorOutput(),
                'exit_code' => $result->exitCode()
            ]);

            return ['error' => 'Failed to retrieve data from council source.'];

        } catch (Exception $e) {
            Log::critical("System error running Python bridge: " . $e->getMessage());
            return ['error' => 'Internal bridge error.'];
        }
    }
}
