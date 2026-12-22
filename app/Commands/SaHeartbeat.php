<?php

namespace App\Commands;

use App\Libraries\SaHubClient;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SaHeartbeat extends BaseCommand
{
    protected $group       = 'OnePMS';
    protected $name        = 'sa:heartbeat';
    protected $description = 'Push live health & KPI telemetry heartbeat from this OnePMS hotel node to SuperAdmin HQ (onepms-sa).';
    protected $usage       = 'sa:heartbeat [--verbose]';
    protected $options     = [
        '--verbose' => 'Print full telemetry payload and HQ response JSON.',
    ];

    public function run(array $params)
    {
        $client = new SaHubClient();
        if (! $client->isConfigured()) {
            CLI::error('SA_HUB_URL atau SA_API_KEY belum dikonfigurasi di .env.');
            return EXIT_ERROR;
        }

        CLI::write('Sending heartbeat [' . $client->getPropertyCode() . '] -> ' . $client->getHubUrl() . '/api/v1/heartbeat ...', 'cyan');

        $res = $client->sendHeartbeat('cron', 12.0);
        if (! empty($res['ok'])) {
            $licText = ! empty($res['license_synced']) ? ' (License synced)' : '';
            CLI::write('OK: ' . ($res['message'] ?? 'Heartbeat recorded.') . $licText, 'green');
            if (CLI::getOption('verbose')) {
                CLI::write(json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            }
            return EXIT_SUCCESS;
        }

        CLI::error('FAILED: ' . ($res['message'] ?? 'Unknown error'));
        return EXIT_ERROR;
    }
}
