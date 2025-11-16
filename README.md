# YoPrint

A Laravel-based CSV product data management system with asynchronous processing capabilities. YoPrint enables bulk product imports through CSV uploads, utilizing queue workers (Laravel Horizon) for efficient background processing.

## Overview

YoPrint is designed to handle large-scale product data imports from CSV files. The system validates, parses, and stores product information using an intelligent UPSERT mechanism based on unique product keys. All file processing is handled asynchronously through Laravel's queue system, monitored via Laravel Horizon.

## Key Features

- **CSV File Upload & Processing**: Upload product CSV files up to 50MB
- **Asynchronous Processing**: Background job processing with Laravel Horizon
- **Smart UPSERT Operations**: Automatically insert or update products based on unique keys
- **Batch Processing**: Efficient batch processing (100 records per batch) with transaction support
- **Progress Tracking**: Real-time upload status monitoring with detailed metrics
- **Error Handling**: Comprehensive error tracking and job retry mechanisms
- **UTF-8 & BOM Support**: Handles various CSV encodings and formats
- **Price Parsing**: Supports multiple currency formats (e.g., $10.99, 10,99, €1.234,56)
- **RESTful API**: Complete API for upload management and status retrieval
- **Product Management**: Full product lifecycle tracking with relationships to source uploads

## Technology Stack

- **Framework**: Laravel 10.x
- **PHP**: ^8.1
- **Database**: MySQL/MariaDB
- **Queue Management**: Laravel Horizon 5.x
- **Cache/Queue Driver**: Redis
- **API Authentication**: Laravel Sanctum
- **Frontend Build**: Vite 5.x
- **CSS Framework**: Tailwind CSS 4.x
- **HTTP Client**: Guzzle

### Development Dependencies

- PHPUnit 10.x (Testing)
- Laravel Pint (Code Style)
- Faker (Test Data Generation)
- Collision (CLI Error Handling)

## Prerequisites

Before installing YoPrint, ensure you have:

- **PHP**: 8.1 or higher
- **Composer**: Latest version
- **MySQL/MariaDB**: 5.7+ / 10.2+
- **Redis**: 6.0+ (for queue management)
- **Node.js**: 18.x or higher
- **NPM**: 9.x or higher
- **Laragon** (for Windows) or equivalent LAMP/LEMP stack

## Installation

### 1. Clone the Repository

```bash
cd C:\laragon\www
git clone <repository-url> yoprint
cd yoprint
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Install Node Dependencies

```bash
npm install
```

### 4. Environment Configuration

Copy the example environment file and generate an application key:

```bash
copy .env.example .env
php artisan key:generate
```

### 5. Configure Environment Variables

Edit `.env` file with your configuration:

```env
APP_NAME=YoPrint
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=yoprint
DB_USERNAME=root
DB_PASSWORD=

# Queue Configuration (Required for CSV Processing)
QUEUE_CONNECTION=redis

# Redis Configuration
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Horizon Configuration (Optional)
HORIZON_PATH=horizon
```

**Important**: Set `QUEUE_CONNECTION=redis` to enable asynchronous processing.

### 6. Create Database

Using Laragon's MySQL:

1. Open HeidiSQL (via Laragon)
2. Create a new database named `yoprint`

Or via command line:

```bash
mysql -u root -e "CREATE DATABASE yoprint CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 7. Run Database Migrations

```bash
php artisan migrate
```

This creates the following tables:
- `file_uploads` - Tracks CSV upload status and processing metrics
- `products` - Stores product data with UPSERT support
- `users`, `failed_jobs`, `personal_access_tokens` - Laravel system tables

### 8. (Optional) Seed Database

```bash
php artisan db:seed
```

### 9. Create Storage Link

```bash
php artisan storage:link
```

### 10. Build Frontend Assets

```bash
npm run build
```

For development with hot reload:

```bash
npm run dev
```

## Running the Application

### Start the Development Server

```bash
php artisan serve
```

Application will be available at: `http://127.0.0.1:8000`

### Start Queue Worker (Laravel Horizon)

**Important**: CSV processing requires a running queue worker.

```bash
php artisan horizon
```

Access Horizon dashboard at: `http://127.0.0.1:8000/horizon`

**Alternative**: Use the basic queue worker (without Horizon):

```bash
php artisan queue:work redis --tries=3 --timeout=600
```

## Usage Guide

### CSV Upload via Web Interface

1. Navigate to `http://127.0.0.1:8000/upload`
2. Select a CSV file (max 50MB)
3. Click "Upload"
4. Monitor processing status in real-time
5. View upload history at `/upload/history`

### Required CSV Format

Your CSV file must include these columns (case-insensitive):

| Column | Required | Description | Example |
|--------|----------|-------------|---------|
| `UNIQUE_KEY` | Yes | Unique identifier for UPSERT | `PROD-12345-S-RED` |
| `PRODUCT_TITLE` | Yes | Product name | `Cotton T-Shirt` |
| `PRODUCT_DESCRIPTION` | No | Product description | `Comfortable cotton tee` |
| `STYLE#` | No | Style/SKU number | `TS-001` |
| `SANMAR_MAINFRAME_COLOR` | No | Color code | `RED` |
| `SIZE` | No | Product size | `M`, `Large`, `XL` |
| `COLOR_NAME` | No | Color display name | `Cherry Red` |
| `PIECE_PRICE` | No | Unit price | `$19.99`, `19,99`, `19.99` |

**Example CSV**:
```csv
UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE
PROD-001-M-BLU,Classic T-Shirt,100% Cotton,TS-100,BLUE,M,Navy Blue,$15.99
PROD-001-L-BLU,Classic T-Shirt,100% Cotton,TS-100,BLUE,L,Navy Blue,$16.99
```

### CSV Upload via API

#### Upload CSV File

```bash
curl -X POST http://127.0.0.1:8000/api/uploads \
  -F "csv_file=@/path/to/products.csv" \
  -H "Accept: application/json"
```

**Response**:
```json
{
  "success": true,
  "message": "File uploaded successfully. Processing started.",
  "data": {
    "upload_id": 1,
    "filename": "products.csv",
    "status": "pending"
  }
}
```

#### Check Upload Status

```bash
curl -X GET http://127.0.0.1:8000/api/uploads/1 \
  -H "Accept: application/json"
```

**Response**:
```json
{
  "success": true,
  "data": {
    "id": 1,
    "filename": "products.csv",
    "file_size": 524288,
    "status": "completed",
    "total_rows": 1000,
    "processed_rows": 998,
    "failed_rows": 2,
    "error_message": null,
    "success_rate": 99.8,
    "processing_duration": 45,
    "created_at": "2025-01-13T10:30:00.000000Z",
    "started_at": "2025-01-13T10:30:05.000000Z",
    "completed_at": "2025-01-13T10:30:50.000000Z"
  }
}
```

#### List All Uploads

```bash
curl -X GET http://127.0.0.1:8000/api/uploads \
  -H "Accept: application/json"
```

#### Delete Upload

```bash
curl -X DELETE http://127.0.0.1:8000/api/uploads/1 \
  -H "Accept: application/json"
```

## API Documentation

### Base URL

```
http://127.0.0.1:8000/api
```

### Endpoints

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/uploads` | Upload CSV file | No |
| `GET` | `/uploads` | List all uploads | No |
| `GET` | `/uploads/{id}` | Get upload status | No |
| `DELETE` | `/uploads/{id}` | Delete upload & file | No |

### Status Values

- `pending` - File uploaded, waiting for processing
- `processing` - Currently being processed
- `completed` - Successfully completed
- `failed` - Processing failed (check `error_message`)

## Database Schema

### `file_uploads` Table

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `filename` | varchar | Original filename |
| `file_path` | varchar | Storage path |
| `file_size` | bigint | File size in bytes |
| `status` | enum | pending/processing/completed/failed |
| `error_message` | text | Error details if failed |
| `total_rows` | int | Total CSV rows (excluding header) |
| `processed_rows` | int | Successfully processed rows |
| `failed_rows` | int | Failed rows |
| `started_at` | timestamp | Processing start time |
| `completed_at` | timestamp | Processing completion time |
| `created_at` | timestamp | Upload timestamp |
| `updated_at` | timestamp | Last update timestamp |

### `products` Table

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `file_upload_id` | bigint | Foreign key to file_uploads |
| `unique_key` | varchar (unique) | Natural key for UPSERT |
| `product_title` | varchar | Product name |
| `product_description` | text | Product description |
| `style_number` | varchar | Style/SKU number |
| `sanmar_mainframe_color` | varchar | Color code |
| `size` | varchar | Product size |
| `color_name` | varchar | Color display name |
| `piece_price` | decimal(10,2) | Unit price |
| `created_at` | timestamp | First import timestamp |
| `updated_at` | timestamp | Last update timestamp |

### Relationships

- `FileUpload` hasMany `Product`
- `Product` belongsTo `FileUpload` (last upload that modified it)

## Queue Configuration

### Laravel Horizon

Horizon provides a beautiful dashboard for monitoring Redis queues:

- **URL**: `http://127.0.0.1:8000/horizon`
- **Configuration**: `config/horizon.php`
- **Dashboard Features**:
  - Real-time job monitoring
  - Failed job management
  - Throughput metrics
  - Wait time tracking

### Queue Settings

Configured in `config/horizon.php`:

- **Batch Size**: 100 records per batch
- **Job Timeout**: 600 seconds (10 minutes)
- **Max Retries**: 3 attempts
- **Connection**: Redis
- **Queue Name**: `default`

### Starting Horizon on Boot (Production)

Add to your supervisor configuration:

```ini
[program:yoprint-horizon]
process_name=%(program_name)s
command=php C:\laragon\www\yoprint\artisan horizon
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=C:\laragon\www\yoprint\storage\logs\horizon.log
stopwaitsecs=3600
```

## Testing

### Run All Tests

```bash
php artisan test
```

### Run Specific Test

```bash
php artisan test --filter FileUploadTest
```

### Run PHPUnit Directly

```bash
vendor/bin/phpunit
```

### Code Coverage

```bash
vendor/bin/phpunit --coverage-html coverage
```

## Project Structure

```
yoprint/
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       └── FileUploadController.php    # CSV upload endpoints
│   ├── Jobs/
│   │   └── ProcessCsvUpload.php           # Queue job for CSV processing
│   ├── Models/
│   │   ├── FileUpload.php                 # Upload tracking model
│   │   └── Product.php                    # Product data model
│   └── Services/
│       └── CsvParserService.php           # CSV parsing logic
├── config/
│   └── horizon.php                        # Horizon configuration
├── database/
│   ├── migrations/
│   │   ├── *_create_file_uploads_table.php
│   │   └── *_create_products_table.php
│   └── seeders/
├── resources/
│   └── views/
│       └── upload/                        # Upload UI views
├── routes/
│   ├── api.php                           # API routes
│   └── web.php                           # Web routes
├── storage/
│   └── app/
│       └── uploads/                      # Uploaded CSV files
└── tests/
    ├── Feature/                          # Integration tests
    └── Unit/                             # Unit tests
```

## Troubleshooting

### Queue Jobs Not Processing

1. Ensure Redis is running:
   ```bash
   redis-cli ping
   ```

2. Check `.env` configuration:
   ```env
   QUEUE_CONNECTION=redis
   ```

3. Restart Horizon:
   ```bash
   php artisan horizon:terminate
   php artisan horizon
   ```

### CSV Upload Fails

1. Check file permissions on `storage/app/uploads`
2. Verify CSV format matches required columns
3. Check logs: `storage/logs/laravel.log`
4. Ensure file size is under 50MB

### Database Connection Issues

1. Verify database exists: `yoprint`
2. Check `.env` database credentials
3. Test connection:
   ```bash
   php artisan tinker
   DB::connection()->getPdo();
   ```

### Horizon Dashboard Not Accessible

1. Ensure middleware allows access (default: `web` middleware)
2. Check route: `http://127.0.0.1:8000/horizon`
3. Review `config/horizon.php` settings

## Development

### Code Style

Format code with Laravel Pint:

```bash
./vendor/bin/pint
```

### Clear Caches

```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### Generate IDE Helper Files

```bash
composer require --dev barryvdh/laravel-ide-helper
php artisan ide-helper:generate
php artisan ide-helper:models
```

## Production Deployment

1. Set environment to production:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   ```

2. Optimize application:
   ```bash
   composer install --optimize-autoloader --no-dev
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

3. Build assets:
   ```bash
   npm run build
   ```

4. Set proper permissions:
   ```bash
   chmod -R 755 storage bootstrap/cache
   ```

5. Configure supervisor for Horizon (see Queue Configuration section)

## Security Considerations

- **CSRF Protection**: All web routes include CSRF protection
- **File Validation**: CSV uploads validated for type and size
- **SQL Injection**: Protected via Eloquent ORM and prepared statements
- **Mass Assignment**: Protected via `$fillable` properties
- **Storage Security**: Uploaded files stored outside public directory

## Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature`
3. Commit changes: `git commit -am 'Add new feature'`
4. Push to branch: `git push origin feature/your-feature`
5. Submit a pull request

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Support

For issues, questions, or contributions, please create an issue in the project repository.

---

**Built with Laravel 10 + Horizon on Laragon**
