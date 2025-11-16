#!/bin/bash

################################################################################
# Laravel Horizon Control Script
################################################################################
#
# This script provides an easy interface to control Laravel Horizon
# queue workers in WSL environment.
#
# Usage:
#   chmod +x horizon-control.sh
#   ./horizon-control.sh [command]
#
# Commands:
#   start       - Start Horizon
#   stop        - Stop Horizon gracefully
#   restart     - Restart Horizon
#   status      - Check Horizon status
#   logs        - View Horizon logs
#   supervisor  - Install/manage Supervisor configuration
#   menu        - Show interactive menu (default)
#
################################################################################

set -e  # Exit on error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
MAGENTA='\033[0;35m'
NC='\033[0m' # No Color

# Determine project directory
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"
SUPERVISOR_CONF="$PROJECT_DIR/config/supervisor/horizon.conf"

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

check_horizon_running() {
    if pgrep -f "artisan horizon" > /dev/null; then
        return 0
    else
        return 1
    fi
}

check_supervisor_running() {
    if sudo supervisorctl status horizon 2>/dev/null | grep -q "RUNNING"; then
        return 0
    else
        return 1
    fi
}

################################################################################
# Horizon Control Functions
################################################################################

start_horizon() {
    print_header "Starting Horizon"

    cd "$PROJECT_DIR"

    # Check if already running
    if check_horizon_running; then
        print_warning "Horizon is already running"
        print_info "PID: $(pgrep -f 'artisan horizon')"
        return 0
    fi

    # Check if managed by supervisor
    if check_command supervisorctl; then
        if sudo supervisorctl status horizon &>/dev/null; then
            print_info "Horizon is managed by Supervisor"
            print_info "Starting via Supervisor..."
            sudo supervisorctl start horizon
            sleep 2
            if check_supervisor_running; then
                print_success "Horizon started via Supervisor"
            else
                print_error "Failed to start Horizon via Supervisor"
                sudo supervisorctl status horizon
            fi
            return
        fi
    fi

    # Manual start
    print_info "Starting Horizon manually..."
    print_warning "Horizon will run in the background"

    nohup php artisan horizon > storage/logs/horizon-manual.log 2>&1 &
    HORIZON_PID=$!

    sleep 2

    if check_horizon_running; then
        print_success "Horizon started successfully"
        print_info "PID: $HORIZON_PID"
        print_info "Logs: $PROJECT_DIR/storage/logs/horizon-manual.log"
    else
        print_error "Failed to start Horizon"
        print_info "Check logs: tail -f storage/logs/horizon-manual.log"
    fi
}

stop_horizon() {
    print_header "Stopping Horizon"

    cd "$PROJECT_DIR"

    # Check if managed by supervisor
    if check_command supervisorctl; then
        if sudo supervisorctl status horizon &>/dev/null; then
            print_info "Stopping via Supervisor..."
            sudo supervisorctl stop horizon
            print_success "Horizon stopped via Supervisor"
            return
        fi
    fi

    # Manual stop
    if ! check_horizon_running; then
        print_warning "Horizon is not running"
        return 0
    fi

    print_info "Stopping Horizon gracefully..."

    # Send SIGTERM for graceful shutdown
    php artisan horizon:terminate

    print_info "Waiting for Horizon to finish current jobs..."

    # Wait up to 30 seconds for graceful shutdown
    for i in {1..30}; do
        if ! check_horizon_running; then
            print_success "Horizon stopped gracefully"
            return 0
        fi
        sleep 1
    done

    # Force kill if still running
    print_warning "Horizon did not stop gracefully, forcing shutdown..."
    pkill -9 -f "artisan horizon"

    if ! check_horizon_running; then
        print_success "Horizon stopped (forced)"
    else
        print_error "Failed to stop Horizon"
    fi
}

restart_horizon() {
    print_header "Restarting Horizon"

    stop_horizon
    sleep 2
    start_horizon
}

status_horizon() {
    print_header "Horizon Status"

    cd "$PROJECT_DIR"

    # Check Supervisor status
    if check_command supervisorctl; then
        if sudo supervisorctl status horizon &>/dev/null; then
            echo -e "${CYAN}Supervisor Status:${NC}"
            sudo supervisorctl status horizon
            echo ""
        fi
    fi

    # Check manual process
    if check_horizon_running; then
        echo -e "${GREEN}Horizon Process:${NC} Running"
        echo -e "${CYAN}PID:${NC} $(pgrep -f 'artisan horizon')"
        echo -e "${CYAN}Memory Usage:${NC}"
        ps -p $(pgrep -f 'artisan horizon') -o pid,rss,cmd | grep horizon
        echo ""
    else
        echo -e "${RED}Horizon Process:${NC} Not Running"
        echo ""
    fi

    # Check Redis connection
    echo -e "${CYAN}Redis Connection:${NC}"
    if php artisan tinker --execute="echo Redis::connection()->ping();" 2>/dev/null | grep -q "PONG"; then
        echo -e "${GREEN}✓${NC} Connected"
    else
        echo -e "${RED}✗${NC} Not Connected"
    fi
    echo ""

    # Check queue stats
    echo -e "${CYAN}Queue Statistics:${NC}"
    php artisan horizon:status 2>/dev/null || print_warning "Run 'php artisan horizon' to see queue statistics"
}

view_logs() {
    print_header "Horizon Logs"

    cd "$PROJECT_DIR"

    echo "Select log to view:"
    echo ""
    echo "1) Horizon stdout (Supervisor)"
    echo "2) Horizon stderr (Supervisor)"
    echo "3) Horizon manual log"
    echo "4) Laravel log (latest)"
    echo "5) All recent errors"
    echo "6) Back to menu"
    echo ""

    read -p "Enter choice [1-6]: " choice

    case $choice in
        1)
            if [ -f storage/logs/horizon-stdout.log ]; then
                tail -f storage/logs/horizon-stdout.log
            else
                print_error "Log file not found: storage/logs/horizon-stdout.log"
            fi
            ;;
        2)
            if [ -f storage/logs/horizon-stderr.log ]; then
                tail -f storage/logs/horizon-stderr.log
            else
                print_error "Log file not found: storage/logs/horizon-stderr.log"
            fi
            ;;
        3)
            if [ -f storage/logs/horizon-manual.log ]; then
                tail -f storage/logs/horizon-manual.log
            else
                print_error "Log file not found: storage/logs/horizon-manual.log"
            fi
            ;;
        4)
            LATEST_LOG=$(ls -t storage/logs/laravel-*.log 2>/dev/null | head -1)
            if [ -n "$LATEST_LOG" ]; then
                tail -f "$LATEST_LOG"
            else
                print_error "No Laravel log files found"
            fi
            ;;
        5)
            print_info "Showing recent errors from all logs..."
            grep -r "ERROR\|CRITICAL\|Exception" storage/logs/ --color=always | tail -50
            ;;
        6)
            return
            ;;
        *)
            print_error "Invalid choice"
            ;;
    esac
}

################################################################################
# Supervisor Management
################################################################################

manage_supervisor() {
    print_header "Supervisor Configuration"

    if ! check_command supervisorctl; then
        print_error "Supervisor is not installed"
        print_info "Install with: sudo apt install supervisor"
        return 1
    fi

    echo "Supervisor Management:"
    echo ""
    echo "1) Install Horizon configuration"
    echo "2) Update configuration"
    echo "3) Remove configuration"
    echo "4) View current configuration"
    echo "5) Supervisor status"
    echo "6) Back to menu"
    echo ""

    read -p "Enter choice [1-6]: " choice

    case $choice in
        1)
            install_supervisor_config
            ;;
        2)
            update_supervisor_config
            ;;
        3)
            remove_supervisor_config
            ;;
        4)
            view_supervisor_config
            ;;
        5)
            sudo supervisorctl status
            ;;
        6)
            return
            ;;
        *)
            print_error "Invalid choice"
            ;;
    esac
}

install_supervisor_config() {
    print_info "Installing Supervisor configuration..."

    if [ ! -f "$SUPERVISOR_CONF" ]; then
        print_error "Supervisor template not found: $SUPERVISOR_CONF"
        return 1
    fi

    # Get current user
    CURRENT_USER=$(whoami)
    print_info "Current user: $CURRENT_USER"

    # Create temporary config with replaced values
    TEMP_CONF="/tmp/horizon-$$.conf"
    sed -e "s|/path/to/yoprint|$PROJECT_DIR|g" \
        -e "s|your-username|$CURRENT_USER|g" \
        "$SUPERVISOR_CONF" > "$TEMP_CONF"

    print_info "Configuration prepared:"
    echo ""
    cat "$TEMP_CONF"
    echo ""

    read -p "Install this configuration? (y/n) " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        rm "$TEMP_CONF"
        print_info "Installation cancelled"
        return 0
    fi

    # Copy to supervisor directory
    sudo cp "$TEMP_CONF" /etc/supervisor/conf.d/horizon.conf
    rm "$TEMP_CONF"

    print_success "Configuration installed"

    # Reload supervisor
    print_info "Reloading Supervisor..."
    sudo supervisorctl reread
    sudo supervisorctl update

    print_success "Supervisor configuration complete"
    print_info "Start with: sudo supervisorctl start horizon"
}

update_supervisor_config() {
    if [ ! -f /etc/supervisor/conf.d/horizon.conf ]; then
        print_error "Supervisor configuration not installed"
        print_info "Install it first with option 1"
        return 1
    fi

    print_warning "This will stop Horizon and reinstall configuration"
    read -p "Continue? (y/n) " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        return 0
    fi

    sudo supervisorctl stop horizon
    install_supervisor_config
    sudo supervisorctl start horizon
}

remove_supervisor_config() {
    if [ ! -f /etc/supervisor/conf.d/horizon.conf ]; then
        print_warning "Supervisor configuration not found"
        return 0
    fi

    print_warning "This will remove Horizon from Supervisor"
    read -p "Continue? (y/n) " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        return 0
    fi

    sudo supervisorctl stop horizon
    sudo rm /etc/supervisor/conf.d/horizon.conf
    sudo supervisorctl reread
    sudo supervisorctl update

    print_success "Supervisor configuration removed"
}

view_supervisor_config() {
    if [ -f /etc/supervisor/conf.d/horizon.conf ]; then
        print_info "Current Supervisor configuration:"
        echo ""
        cat /etc/supervisor/conf.d/horizon.conf
    else
        print_warning "Supervisor configuration not installed"
    fi
}

################################################################################
# Interactive Menu
################################################################################

show_menu() {
    clear

    echo -e "${GREEN}"
    echo "╔═══════════════════════════════════════════════════════╗"
    echo "║                                                       ║"
    echo "║         Laravel Horizon Control Panel                ║"
    echo "║         Project: YoPrint                              ║"
    echo "║                                                       ║"
    echo "╚═══════════════════════════════════════════════════════╝"
    echo -e "${NC}\n"

    # Show current status
    if check_horizon_running; then
        echo -e "Status: ${GREEN}Running${NC}"
    else
        echo -e "Status: ${RED}Stopped${NC}"
    fi

    if check_command supervisorctl && sudo supervisorctl status horizon &>/dev/null; then
        echo -e "Managed by: ${CYAN}Supervisor${NC}"
    else
        echo -e "Managed by: ${YELLOW}Manual${NC}"
    fi

    echo ""
    echo -e "${CYAN}Available Commands:${NC}"
    echo ""
    echo "1) Start Horizon"
    echo "2) Stop Horizon"
    echo "3) Restart Horizon"
    echo "4) View Status"
    echo "5) View Logs"
    echo "6) Manage Supervisor"
    echo "7) Clear Horizon Cache"
    echo "8) Pause Horizon"
    echo "9) Continue Horizon"
    echo "0) Exit"
    echo ""

    read -p "Enter choice [0-9]: " choice

    case $choice in
        1) start_horizon; pause_menu ;;
        2) stop_horizon; pause_menu ;;
        3) restart_horizon; pause_menu ;;
        4) status_horizon; pause_menu ;;
        5) view_logs; pause_menu ;;
        6) manage_supervisor; pause_menu ;;
        7) clear_cache; pause_menu ;;
        8) pause_horizon; pause_menu ;;
        9) continue_horizon; pause_menu ;;
        0) exit 0 ;;
        *) print_error "Invalid option"; sleep 2 ;;
    esac
}

pause_menu() {
    echo ""
    read -p "Press Enter to continue..."
}

clear_cache() {
    print_header "Clearing Horizon Cache"

    cd "$PROJECT_DIR"

    php artisan horizon:clear
    print_success "Horizon cache cleared"
}

pause_horizon() {
    print_header "Pausing Horizon"

    cd "$PROJECT_DIR"

    php artisan horizon:pause
    print_success "Horizon paused (will finish current jobs but not start new ones)"
}

continue_horizon() {
    print_header "Continuing Horizon"

    cd "$PROJECT_DIR"

    php artisan horizon:continue
    print_success "Horizon resumed"
}

################################################################################
# Main Entry Point
################################################################################

main() {
    # Check if running in WSL or Linux
    if ! uname -a | grep -qi "linux"; then
        print_error "This script must be run in WSL or Linux"
        exit 1
    fi

    # Change to project directory
    cd "$PROJECT_DIR"

    # Handle command line arguments
    case "${1:-menu}" in
        start)
            start_horizon
            ;;
        stop)
            stop_horizon
            ;;
        restart)
            restart_horizon
            ;;
        status)
            status_horizon
            ;;
        logs)
            view_logs
            ;;
        supervisor)
            manage_supervisor
            ;;
        menu|"")
            while true; do
                show_menu
            done
            ;;
        help|-h|--help)
            echo "Usage: $0 [command]"
            echo ""
            echo "Commands:"
            echo "  start       - Start Horizon"
            echo "  stop        - Stop Horizon gracefully"
            echo "  restart     - Restart Horizon"
            echo "  status      - Check Horizon status"
            echo "  logs        - View Horizon logs"
            echo "  supervisor  - Manage Supervisor configuration"
            echo "  menu        - Show interactive menu (default)"
            echo ""
            ;;
        *)
            print_error "Unknown command: $1"
            echo "Run '$0 help' for usage information"
            exit 1
            ;;
    esac
}

# Run main function
main "$@"
