# Laravel Horizon WSL Setup Scripts

This directory contains scripts to set up and manage Laravel Horizon with PCNTL support on WSL (Windows Subsystem for Linux).

## Overview

Laravel Horizon requires the PCNTL PHP extension, which is not available on native Windows. These scripts help you set up a complete WSL environment with:

- PHP with PCNTL extension
- Redis server
- Laravel Horizon
- Supervisor for process management
- Helper scripts for easy control

## Files in This Directory

1. **setup-wsl.sh** - Automated WSL environment setup script
2. **horizon-control.sh** - Interactive Horizon management script
3. **README.md** - This file

## Quick Start Guide

### Step 1: Access WSL

Open Windows Terminal or PowerShell and start WSL:

```bash
wsl
```

Navigate to your project directory:

```bash
# If using Windows path (mounted drive)
cd /mnt/c/laragon/www/yoprint

# OR if using WSL home directory
cd ~/yoprint
```

### Step 2: Make Scripts Executable

```bash
chmod +x scripts/setup-wsl.sh
chmod +x scripts/horizon-control.sh
```

### Step 3: Run Setup Script

```bash
./scripts/setup-wsl.sh
```

This script will:
- Check for PHP and install if missing
- Install required PHP extensions (PCNTL, Redis, etc.)
- Install Composer if needed
- Install and start Redis server
- Set up your Laravel project
- Create .env from .env.example if needed
- Install Composer dependencies
- Generate application key
- Optionally install Supervisor

### Step 4: Configure Database

Edit your `.env` file to point to the correct database:

```bash
# If using MySQL in Laragon (Windows)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=yoprint
DB_USERNAME=root
DB_PASSWORD=

# If using MySQL in WSL
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=yoprint
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

Run migrations:

```bash
php artisan migrate
```

### Step 5: Start Horizon

Use the control script:

```bash
./scripts/horizon-control.sh
```

Or start manually:

```bash
php artisan horizon
```

## Using the Control Script

The `horizon-control.sh` script provides an interactive menu for managing Horizon:

### Interactive Menu Mode (Default)

```bash
./scripts/horizon-control.sh
```

This shows a menu with options:
1. Start Horizon
2. Stop Horizon
3. Restart Horizon
4. View Status
5. View Logs
6. Manage Supervisor
7. Clear Horizon Cache
8. Pause Horizon
9. Continue Horizon
0. Exit

### Command Line Mode

You can also use direct commands:

```bash
# Start Horizon
./scripts/horizon-control.sh start

# Stop Horizon
./scripts/horizon-control.sh stop

# Restart Horizon
./scripts/horizon-control.sh restart

# Check status
./scripts/horizon-control.sh status

# View logs
./scripts/horizon-control.sh logs

# Manage Supervisor
./scripts/horizon-control.sh supervisor
```

## Supervisor Setup (Production)

For production or persistent development, use Supervisor to keep Horizon running:

### 1. Install Supervisor Configuration

Run the control script:

```bash
./scripts/horizon-control.sh supervisor
```

Select option "1) Install Horizon configuration"

This will:
- Prepare the configuration with correct paths
- Install it to `/etc/supervisor/conf.d/horizon.conf`
- Reload Supervisor
- Show you how to start it

### 2. Manual Supervisor Installation

Alternatively, install manually:

```bash
# Copy and prepare config
sudo cp config/supervisor/horizon.conf /etc/supervisor/conf.d/

# Edit the file
sudo nano /etc/supervisor/conf.d/horizon.conf

# Update these placeholders:
# - /path/to/yoprint -> /mnt/c/laragon/www/yoprint (or your actual path)
# - your-username -> your WSL username (run: whoami)

# Reload Supervisor
sudo supervisorctl reread
sudo supervisorctl update

# Start Horizon
sudo supervisorctl start horizon

# Check status
sudo supervisorctl status horizon
```

### 3. Supervisor Commands

```bash
# Start Horizon
sudo supervisorctl start horizon

# Stop Horizon
sudo supervisorctl stop horizon

# Restart Horizon
sudo supervisorctl restart horizon

# View status
sudo supervisorctl status horizon

# View logs
sudo supervisorctl tail -f horizon
sudo supervisorctl tail -f horizon stderr

# View all processes
sudo supervisorctl status
```

## Testing Horizon

### Create a Test Job

Create a simple test job:

```bash
php artisan make:job TestHorizonJob
```

Edit `app/Jobs/TestHorizonJob.php`:

```php
<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class TestHorizonJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle()
    {
        Log::info('Test Horizon Job executed successfully!');
        sleep(5); // Simulate work
        Log::info('Test Horizon Job completed!');
    }
}
```

### Dispatch the Job

In `tinker` or a controller:

```bash
php artisan tinker
```

```php
\App\Jobs\TestHorizonJob::dispatch();
```

### Monitor Execution

1. **Horizon Dashboard**: Visit `http://localhost:8000/horizon` (after running `php artisan serve`)
2. **Logs**: Check `storage/logs/laravel.log`
3. **Control Script**: Run `./scripts/horizon-control.sh status`

## Accessing Horizon Dashboard

### Start Laravel Server

```bash
php artisan serve
```

### Access Dashboard

Open browser: `http://127.0.0.1:8000/horizon`

### Secure Dashboard (Production)

Edit `app/Providers/HorizonServiceProvider.php`:

```php
protected function gate()
{
    Gate::define('viewHorizon', function ($user) {
        return in_array($user->email, [
            'admin@example.com',
        ]);
    });
}
```

## Troubleshooting

### Issue: PCNTL Extension Not Found

**Solution**: Run the setup script again:

```bash
./scripts/setup-wsl.sh
```

Or install manually:

```bash
sudo apt update
sudo apt install php8.2-pcntl
sudo service php8.2-fpm restart
```

### Issue: Redis Connection Failed

**Check if Redis is running**:

```bash
sudo service redis-server status
```

**Start Redis**:

```bash
sudo service redis-server start
```

**Test connection**:

```bash
php artisan tinker
>>> Redis::connection()->ping();
# Should return: "PONG"
```

### Issue: Permission Denied on Storage

**Fix permissions**:

```bash
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

### Issue: Supervisor Not Starting Horizon

**Check logs**:

```bash
sudo supervisorctl tail -f horizon stderr
```

**Common causes**:
- Incorrect project path in config
- Wrong user in config
- PHP not in PATH for configured user
- Redis not running

**Verify configuration**:

```bash
cat /etc/supervisor/conf.d/horizon.conf
```

### Issue: Horizon Dashboard Shows No Workers

**Possible causes**:
1. Horizon not running - check status
2. Redis connection issue - test in tinker
3. Queue configuration incorrect - check `.env`

**Verify**:

```bash
./scripts/horizon-control.sh status
```

## Development Workflow

### Daily Development

1. **Start WSL**:
   ```bash
   wsl
   cd /mnt/c/laragon/www/yoprint
   ```

2. **Start Services**:
   ```bash
   # If using Supervisor
   sudo supervisorctl start horizon

   # If manual
   ./scripts/horizon-control.sh start
   ```

3. **Develop**:
   - Edit code in Windows using your favorite IDE
   - Files are automatically synced to WSL

4. **Stop Services** (when done):
   ```bash
   ./scripts/horizon-control.sh stop
   ```

### Code Changes Requiring Restart

When you modify:
- Job classes
- Queue configuration
- Horizon configuration

**Restart Horizon**:

```bash
./scripts/horizon-control.sh restart
```

Or if using Supervisor:

```bash
sudo supervisorctl restart horizon
```

## Production Deployment

### Recommended Setup

1. **Use Supervisor** - Ensures Horizon stays running
2. **Set Environment** - Configure `.env` for production:
   ```
   APP_ENV=production
   APP_DEBUG=false
   QUEUE_CONNECTION=redis
   ```

3. **Configure Horizon** - Edit `config/horizon.php`:
   - Set appropriate process counts for production
   - Configure memory limits
   - Set proper timeout values

4. **Log Rotation** - Configure logrotate for Horizon logs:

Create `/etc/logrotate.d/horizon`:

```
/path/to/yoprint/storage/logs/horizon*.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
    sharedscripts
}
```

5. **Monitoring** - Set up monitoring:
   - Check Horizon status regularly
   - Monitor failed jobs
   - Set up alerts for queue backlog

### Deployment Commands

```bash
# Pull latest code
git pull origin main

# Install dependencies
composer install --no-dev --optimize-autoloader

# Run migrations
php artisan migrate --force

# Clear caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart Horizon
sudo supervisorctl restart horizon
```

## Advanced Configuration

### Multiple Queues

Edit `config/horizon.php`:

```php
'defaults' => [
    'supervisor-1' => [
        'connection' => 'redis',
        'queue' => ['high', 'default', 'low'],
        'balance' => 'auto',
        'processes' => 10,
        'tries' => 3,
    ],
],
```

Dispatch to specific queue:

```php
TestJob::dispatch()->onQueue('high');
```

### Custom Redis Connection

Edit `.env`:

```
REDIS_HOST=your-redis-host
REDIS_PASSWORD=your-redis-password
REDIS_PORT=6379
```

### Failed Job Handling

View failed jobs:

```bash
php artisan queue:failed
```

Retry failed job:

```bash
php artisan queue:retry {id}
```

Retry all failed jobs:

```bash
php artisan queue:retry all
```

## Getting Help

### Check Logs

1. **Laravel logs**: `storage/logs/laravel.log`
2. **Horizon stdout**: `storage/logs/horizon-stdout.log`
3. **Horizon stderr**: `storage/logs/horizon-stderr.log`
4. **Supervisor logs**: `/var/log/supervisor/`

### Useful Commands

```bash
# Check PHP extensions
php -m | grep pcntl
php -m | grep redis

# Test Redis
redis-cli ping

# View queue stats
php artisan horizon:status

# Clear everything
php artisan horizon:clear
php artisan cache:clear
php artisan config:clear
php artisan queue:restart
```

### Resources

- [Laravel Horizon Documentation](https://laravel.com/docs/horizon)
- [Laravel Queue Documentation](https://laravel.com/docs/queues)
- [Redis Documentation](https://redis.io/documentation)
- [Supervisor Documentation](http://supervisord.org/)

## Contributing

If you improve these scripts, please update this README and document any new features or changes.

---

**Note**: These scripts are designed for the YoPrint project running on Laragon with WSL integration. Adjust paths and configurations as needed for your specific setup.
