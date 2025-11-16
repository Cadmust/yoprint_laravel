#!/bin/bash

################################################################################
# WSL Environment Setup Script for YoPrint Laravel Project
################################################################################
#
# This script automates the setup of a WSL environment for running Laravel
# Horizon with PCNTL support.
#
# Usage:
#   chmod +x setup-wsl.sh
#   ./setup-wsl.sh
#
################################################################################

set -e  # Exit on error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Project configuration
PROJECT_NAME="YoPrint"
REQUIRED_PHP_VERSION="8.1"
REQUIRED_PHP_EXTENSIONS=("pcntl" "redis" "pdo" "pdo_mysql" "mbstring" "xml" "curl" "zip" "bcmath" "json" "openssl" "tokenizer")

################################################################################
# Helper Functions
################################################################################

print_header() {
    echo -e "\n${BLUE}========================================${NC}"
    echo -e "${BLUE}$1${NC}"
    echo -e "${BLUE}========================================${NC}\n"
}

print_success() {
    echo -e "${GREEN}✓${NC} $1"
}

print_error() {
    echo -e "${RED}✗${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}!${NC} $1"
}

print_info() {
    echo -e "${BLUE}ℹ${NC} $1"
}

check_command() {
    if command -v "$1" &> /dev/null; then
        return 0
    else
        return 1
    fi
}

################################################################################
# Environment Checks
################################################################################

check_wsl() {
    print_header "Checking WSL Environment"

    if grep -qi microsoft /proc/version; then
        print_success "Running in WSL environment"
        return 0
    else
        print_warning "Not running in WSL. This script is designed for WSL."
        read -p "Continue anyway? (y/n) " -n 1 -r
        echo
        if [[ ! $REPLY =~ ^[Yy]$ ]]; then
            exit 1
        fi
    fi
}

check_php() {
    print_header "Checking PHP Installation"

    if ! check_command php; then
        print_error "PHP is not installed"
        print_info "Installing PHP..."

        sudo apt update
        sudo apt install -y software-properties-common
        sudo add-apt-repository -y ppa:ondrej/php
        sudo apt update
        sudo apt install -y php8.2 php8.2-cli php8.2-fpm

        print_success "PHP installed"
    else
        PHP_VERSION=$(php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;")
        print_success "PHP $PHP_VERSION is installed"
    fi
}

check_php_extensions() {
    print_header "Checking PHP Extensions"

    MISSING_EXTENSIONS=()

    for ext in "${REQUIRED_PHP_EXTENSIONS[@]}"; do
        if php -m | grep -qi "^$ext$"; then
            print_success "Extension '$ext' is installed"
        else
            print_warning "Extension '$ext' is NOT installed"
            MISSING_EXTENSIONS+=("$ext")
        fi
    done

    if [ ${#MISSING_EXTENSIONS[@]} -gt 0 ]; then
        print_info "Installing missing PHP extensions..."

        # Get PHP version for package names
        PHP_VERSION=$(php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;")

        for ext in "${MISSING_EXTENSIONS[@]}"; do
            # Map extension names to package names
            case $ext in
                "pdo"|"json"|"tokenizer"|"openssl")
                    # These are usually included in php-common
                    continue
                    ;;
                "pdo_mysql")
                    PACKAGE="php${PHP_VERSION}-mysql"
                    ;;
                *)
                    PACKAGE="php${PHP_VERSION}-${ext}"
                    ;;
            esac

            print_info "Installing $PACKAGE..."
            sudo apt install -y "$PACKAGE" || print_warning "Could not install $PACKAGE"
        done

        print_success "PHP extensions installation completed"
    else
        print_success "All required PHP extensions are installed"
    fi
}

check_composer() {
    print_header "Checking Composer Installation"

    if ! check_command composer; then
        print_error "Composer is not installed"
        print_info "Installing Composer..."

        cd /tmp
        curl -sS https://getcomposer.org/installer -o composer-setup.php
        sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer
        rm composer-setup.php

        print_success "Composer installed"
    else
        COMPOSER_VERSION=$(composer --version | grep -oP '\d+\.\d+\.\d+' | head -1)
        print_success "Composer $COMPOSER_VERSION is installed"
    fi
}

check_redis() {
    print_header "Checking Redis Installation"

    if ! check_command redis-server; then
        print_error "Redis is not installed"
        print_info "Installing Redis..."

        sudo apt update
        sudo apt install -y redis-server

        print_success "Redis installed"
    else
        print_success "Redis is installed"
    fi

    # Check if Redis is running
    if sudo service redis-server status &> /dev/null; then
        print_success "Redis is running"
    else
        print_info "Starting Redis..."
        sudo service redis-server start
        print_success "Redis started"
    fi
}

check_mysql() {
    print_header "Checking MySQL Client"

    if ! check_command mysql; then
        print_warning "MySQL client is not installed"
        print_info "Installing MySQL client..."

        sudo apt update
        sudo apt install -y mysql-client

        print_success "MySQL client installed"
    else
        print_success "MySQL client is installed"
    fi
}

################################################################################
# Project Setup
################################################################################

setup_project() {
    print_header "Setting Up Laravel Project"

    # Determine project path
    SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
    PROJECT_DIR="$(dirname "$SCRIPT_DIR")"

    print_info "Project directory: $PROJECT_DIR"

    cd "$PROJECT_DIR"

    # Check if .env exists
    if [ ! -f .env ]; then
        if [ -f .env.example ]; then
            print_info "Creating .env from .env.example..."
            cp .env.example .env
            print_success ".env file created"
        else
            print_error ".env.example not found"
            exit 1
        fi
    else
        print_success ".env file exists"
    fi

    # Install Composer dependencies
    if [ ! -d vendor ]; then
        print_info "Installing Composer dependencies..."
        composer install --no-interaction --prefer-dist --optimize-autoloader
        print_success "Composer dependencies installed"
    else
        print_success "Composer dependencies already installed"
    fi

    # Generate application key if needed
    if ! grep -q "APP_KEY=base64:" .env; then
        print_info "Generating application key..."
        php artisan key:generate --ansi
        print_success "Application key generated"
    else
        print_success "Application key already exists"
    fi

    # Create storage directories
    print_info "Setting up storage directories..."
    mkdir -p storage/logs
    mkdir -p storage/framework/{sessions,views,cache}
    mkdir -p storage/app/public

    # Set permissions
    chmod -R 775 storage
    chmod -R 775 bootstrap/cache

    print_success "Storage directories configured"

    # Create storage link
    if [ ! -L public/storage ]; then
        print_info "Creating storage link..."
        php artisan storage:link
        print_success "Storage link created"
    else
        print_success "Storage link already exists"
    fi
}

setup_database() {
    print_header "Database Setup"

    print_warning "Database migration is manual. Please ensure:"
    print_info "1. MySQL/MariaDB is running (in Laragon or WSL)"
    print_info "2. Database credentials in .env are correct"
    print_info "3. Database exists"

    read -p "Run migrations now? (y/n) " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        php artisan migrate --force || print_warning "Migration failed. Check database connection."
    else
        print_info "Skipping migrations. Run manually: php artisan migrate"
    fi
}

setup_redis_config() {
    print_header "Configuring Redis for Queues"

    # Check .env for queue configuration
    if grep -q "QUEUE_CONNECTION=redis" .env; then
        print_success "Queue connection already set to redis"
    else
        print_info "Setting queue connection to redis..."
        sed -i 's/QUEUE_CONNECTION=.*/QUEUE_CONNECTION=redis/' .env || \
        echo "QUEUE_CONNECTION=redis" >> .env
        print_success "Queue connection set to redis"
    fi

    # Test Redis connection
    print_info "Testing Redis connection..."
    if php artisan tinker --execute="echo Redis::connection()->ping();" | grep -q "PONG"; then
        print_success "Redis connection successful"
    else
        print_warning "Could not verify Redis connection"
    fi
}

install_supervisor() {
    print_header "Supervisor Installation"

    if ! check_command supervisorctl; then
        print_warning "Supervisor is not installed"
        read -p "Install Supervisor? (y/n) " -n 1 -r
        echo
        if [[ $REPLY =~ ^[Yy]$ ]]; then
            sudo apt update
            sudo apt install -y supervisor
            print_success "Supervisor installed"

            # Start supervisor service
            sudo service supervisor start
            print_success "Supervisor service started"
        else
            print_info "Skipping Supervisor installation"
            print_info "You can install it later with: sudo apt install supervisor"
        fi
    else
        print_success "Supervisor is already installed"

        # Check if supervisor is running
        if sudo service supervisor status &> /dev/null; then
            print_success "Supervisor is running"
        else
            print_info "Starting Supervisor..."
            sudo service supervisor start
        fi
    fi
}

################################################################################
# Main Setup Flow
################################################################################

main() {
    clear

    echo -e "${GREEN}"
    echo "╔═══════════════════════════════════════════════════════╗"
    echo "║                                                       ║"
    echo "║     YoPrint WSL Environment Setup Script             ║"
    echo "║     Laravel Horizon with PCNTL Support               ║"
    echo "║                                                       ║"
    echo "╚═══════════════════════════════════════════════════════╝"
    echo -e "${NC}\n"

    print_warning "This script will install and configure:"
    echo "  - PHP and required extensions (including PCNTL)"
    echo "  - Composer"
    echo "  - Redis server"
    echo "  - MySQL client"
    echo "  - Laravel project dependencies"
    echo "  - Supervisor (optional)"
    echo ""

    read -p "Continue with setup? (y/n) " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        print_info "Setup cancelled"
        exit 0
    fi

    # System checks and installations
    check_wsl
    check_php
    check_php_extensions
    check_composer
    check_redis
    check_mysql

    # Project setup
    setup_project
    setup_database
    setup_redis_config

    # Optional supervisor installation
    install_supervisor

    # Final summary
    print_header "Setup Complete!"

    echo -e "${GREEN}"
    echo "Next Steps:"
    echo -e "${NC}"
    echo "1. Configure your .env file with correct database credentials"
    echo "2. Run migrations: php artisan migrate"
    echo "3. Configure Supervisor (see scripts/README.md)"
    echo "4. Use horizon-control.sh to manage Horizon"
    echo ""

    print_success "WSL environment is ready for Laravel Horizon!"

    print_info "To start Horizon manually, run:"
    echo "  php artisan horizon"
    echo ""
    print_info "To use the control script, run:"
    echo "  ./scripts/horizon-control.sh"
    echo ""
}

# Run main function
main
