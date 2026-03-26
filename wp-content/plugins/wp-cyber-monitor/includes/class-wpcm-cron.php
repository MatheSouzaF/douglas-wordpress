<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Cron {

    public static function init(): void {
        add_filter( 'cron_schedules', [ self::class, 'add_schedules' ] );
        add_action( 'wpcm_daily_scan', [ self::class, 'run_daily' ] );
        add_action( 'wpcm_weekly_scan', [ self::class, 'run_weekly' ] );
    }

    public static function add_schedules( array $schedules ): array {
        $schedules['wpcm_weekly'] = [
            'interval' => WEEK_IN_SECONDS,
            'display'  => 'Semanal (WP Cyber Monitor)',
        ];
        return $schedules;
    }

    public static function schedule(): void {
        if ( ! wp_next_scheduled( 'wpcm_daily_scan' ) ) {
            wp_schedule_event( time(), 'daily', 'wpcm_daily_scan' );
        }
        if ( ! wp_next_scheduled( 'wpcm_weekly_scan' ) ) {
            wp_schedule_event( time(), 'wpcm_weekly', 'wpcm_weekly_scan' );
        }
    }

    public static function unschedule(): void {
        wp_clear_scheduled_hook( 'wpcm_daily_scan' );
        wp_clear_scheduled_hook( 'wpcm_weekly_scan' );
    }

    public static function run_daily(): void {
        $report = WPCM_Scanner::run( 'daily' );

        // Only send email if there are critical alerts
        $critical = $report['alert_count']['critical'] ?? 0;
        if ( $critical > 0 ) {
            WPCM_Email::send_report( $report );
        }
    }

    public static function run_weekly(): void {
        $report = WPCM_Scanner::run( 'weekly' );
        WPCM_Email::send_report( $report );
    }
}
