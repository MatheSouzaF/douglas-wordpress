<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Scanner {

    private const MODULE_MAP = [
        'scripts'      => 'WPCM_Module_Scripts',
        'plugins'      => 'WPCM_Module_Plugins',
        'security'     => 'WPCM_Module_Security',
        'compliance'   => 'WPCM_Module_Compliance',
        'availability' => 'WPCM_Module_Availability',
    ];

    private const SCORE_WEIGHTS = [
        'security'     => 35,
        'plugins'      => 30,
        'scripts'      => 20,
        'compliance'   => 15,
    ];

    public static function run( string $scan_type = 'daily', array $modules_override = [] ): array {
        $settings = get_option( 'wpcm_settings', [] );
        $enabled  = $modules_override ?: ( $settings['modules_enabled'] ?? [] );

        $report = [
            'timestamp'   => current_time( 'mysql' ),
            'site_url'    => $settings['site_url'] ?? home_url(),
            'scan_type'   => $scan_type,
            'score_geral' => 100,
            'modules'     => [],
            'alerts'      => [],
        ];

        foreach ( self::MODULE_MAP as $key => $class ) {
            if ( ! empty( $enabled ) && empty( $enabled[ $key ] ) ) {
                continue;
            }

            // Daily scan: skip compliance (weekly only)
            if ( $scan_type === 'daily' && in_array( $key, [ 'compliance' ], true ) ) {
                continue;
            }

            $module_result = $class::scan();
            $report['modules'][] = $module_result;

            // Collect all alerts
            foreach ( $module_result['alerts'] ?? [] as $alert ) {
                $alert['module'] = $key;
                $report['alerts'][] = $alert;
            }
        }

        // Calculate overall score
        $report['score_geral'] = self::calculate_score( $report['modules'] );

        // Sort alerts by severity
        usort( $report['alerts'], function ( $a, $b ) {
            $order = [ 'critical' => 0, 'warning' => 1, 'info' => 2 ];
            return ( $order[ $a['level'] ] ?? 3 ) <=> ( $order[ $b['level'] ] ?? 3 );
        } );

        // Count alerts
        $report['alert_count'] = [
            'critical' => count( array_filter( $report['alerts'], fn( $a ) => $a['level'] === 'critical' ) ),
            'warning'  => count( array_filter( $report['alerts'], fn( $a ) => $a['level'] === 'warning' ) ),
            'info'     => count( array_filter( $report['alerts'], fn( $a ) => $a['level'] === 'info' ) ),
        ];

        // Save to database
        self::save_report( $report );

        return $report;
    }

    private static function calculate_score( array $modules ): int {
        $score = 100;

        foreach ( $modules as $mod ) {
            $key = $mod['module'] ?? '';
            $weight = self::SCORE_WEIGHTS[ $key ] ?? 10;

            $penalty = 0;
            foreach ( $mod['alerts'] ?? [] as $alert ) {
                switch ( $alert['level'] ) {
                    case 'critical': $penalty += 25; break;
                    case 'warning':  $penalty += 10; break;
                    case 'info':     $penalty += 2;  break;
                }
            }

            $module_score = max( 0, 100 - $penalty );
            $weighted_deduction = ( ( 100 - $module_score ) / 100 ) * $weight;
            $score -= $weighted_deduction;
        }

        return max( 0, min( 100, (int) round( $score ) ) );
    }

    private static function save_report( array $report ): void {
        global $wpdb;
        $table = $wpdb->prefix . 'wpcm_reports';

        $wpdb->insert( $table, [
            'scan_type'            => $report['scan_type'],
            'report_json'          => wp_json_encode( $report ),
            'score_geral'          => $report['score_geral'],
            'alert_count_critical' => $report['alert_count']['critical'],
            'alert_count_warning'  => $report['alert_count']['warning'],
            'alert_count_info'     => $report['alert_count']['info'],
            'created_at'           => $report['timestamp'],
        ] );
    }
}
