<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ConfigValidator;

class ValidateConfigCommand extends Command
{
    protected $signature = 'config:validate';
    protected $description = 'Validate required configuration values and service connections';

    private $configValidator;

    public function __construct(ConfigValidator $configValidator)
    {
        parent::__construct();
        $this->configValidator = $configValidator;
    }

    public function handle(): void
    {
        $this->info('Validating configuration...');

        $results = $this->configValidator->validateAll();

        if (empty($results['missing_configs']) && $results['database_connection'] && $results['redis_connection']) {
            $this->info('✓ All configurations are valid');
            $this->info('✓ Database connection is working');
            $this->info('✓ Redis connection is working');
        } else {
            $this->error('Configuration validation failed:');
            
            if (!empty($results['missing_configs'])) {
                $this->error('Missing required configurations: ' . implode(', ', $results['missing_configs']));
            }
            
            if (!$results['database_connection']) {
                $this->error('Database connection failed');
            }
            
            if (!$results['redis_connection']) {
                $this->error('Redis connection failed');
            }
            
            exit(1);
        }
    }
}