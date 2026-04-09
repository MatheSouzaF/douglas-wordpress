<?php
/**
 * Plugin Name: Dz Cyber Monitor
 * Plugin URI: https://dzigual.com.br
 * Description: Agente automatizado de monitoramento de seguranca, performance e conformidade para WordPress.
 * Version: 1.0.0
 * Author: Dzigual
 * Author URI: https://dzigual.com.br
 * Text Domain: wp-cyber-monitor
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WPCM_VERSION', '1.0.0' );
define( 'WPCM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPCM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPCM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

final class WP_Cyber_Monitor {

    private static ?self $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies(): void {
        require_once WPCM_PLUGIN_DIR . 'includes/class-wpcm-scanner.php';
        require_once WPCM_PLUGIN_DIR . 'includes/class-wpcm-report.php';
        require_once WPCM_PLUGIN_DIR . 'includes/class-wpcm-email.php';
        require_once WPCM_PLUGIN_DIR . 'includes/class-wpcm-cron.php';

        // Modules
        require_once WPCM_PLUGIN_DIR . 'includes/modules/class-module-scripts.php';
        require_once WPCM_PLUGIN_DIR . 'includes/modules/class-module-plugins.php';
        require_once WPCM_PLUGIN_DIR . 'includes/modules/class-module-security.php';
        require_once WPCM_PLUGIN_DIR . 'includes/modules/class-module-compliance.php';
        require_once WPCM_PLUGIN_DIR . 'includes/modules/class-module-availability.php';

        if ( is_admin() ) {
            require_once WPCM_PLUGIN_DIR . 'admin/class-wpcm-admin.php';
        }
    }

    private function init_hooks(): void {
        register_activation_hook( __FILE__, [ $this, 'activate' ] );
        register_deactivation_hook( __FILE__, [ $this, 'deactivate' ] );

        add_action( 'init', [ $this, 'init' ] );

        WPCM_Cron::init();

        if ( is_admin() ) {
            WPCM_Admin::init();
        }
    }

    public function init(): void {
        load_plugin_textdomain( 'wp-cyber-monitor', false, dirname( WPCM_PLUGIN_BASENAME ) . '/languages' );
    }

    public function activate(): void {
        $defaults = [
            'site_url'          => home_url(),
            'site_type'         => 'institucional',
            'alert_emails'      => get_option( 'admin_email' ),
            'scripts_whitelist' => '',
            'critical_plugins'  => '',
            'scan_frequency'    => 'daily',
            'modules_enabled'   => [
                'scripts'      => true,
                'plugins'      => true,
                'security'     => true,
                'compliance'   => true,
                'availability' => true,
            ],
        ];

        if ( ! get_option( 'wpcm_settings' ) ) {
            add_option( 'wpcm_settings', $defaults );
        }

        // Create reports table
        global $wpdb;
        $table = $wpdb->prefix . 'wpcm_reports';
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            scan_type VARCHAR(20) NOT NULL DEFAULT 'daily',
            report_json LONGTEXT NOT NULL,
            score_geral INT NOT NULL DEFAULT 0,
            alert_count_critical INT NOT NULL DEFAULT 0,
            alert_count_warning INT NOT NULL DEFAULT 0,
            alert_count_info INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY scan_type (scan_type),
            KEY created_at (created_at)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        WPCM_Cron::schedule();
    }

    public function deactivate(): void {
        WPCM_Cron::unschedule();
    }
}

WP_Cyber_Monitor::instance();

    
