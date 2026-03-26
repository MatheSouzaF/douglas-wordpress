<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Module_Plugins {

    public static function scan(): array {
        $result = [
            'module'  => 'plugins',
            'label'   => 'Plugins & Core WordPress',
            'status'  => 'ok',
            'plugins' => [],
            'core'    => [],
            'alerts'  => [],
        ];

        if ( ! function_exists( 'get_plugins' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if ( ! function_exists( 'get_plugin_updates' ) ) {
            require_once ABSPATH . 'wp-admin/includes/update.php';
        }

        // Core WordPress check
        $wp_version = get_bloginfo( 'version' );
        $core_updates = get_core_updates();
        $core_latest = ! empty( $core_updates ) && isset( $core_updates[0]->version ) ? $core_updates[0]->version : $wp_version;

        $result['core'] = [
            'installed' => $wp_version,
            'latest'    => $core_latest,
            'up_to_date' => version_compare( $wp_version, $core_latest, '>=' ),
        ];

        if ( ! $result['core']['up_to_date'] ) {
            // Check how old the current version is
            $result['alerts'][] = [
                'level'       => 'critical',
                'description' => "Core WordPress desatualizado: {$wp_version} (disponivel: {$core_latest})",
                'evidence'    => "Versao instalada: {$wp_version}",
                'action'      => 'Atualizar o WordPress para a versao mais recente o mais rapido possivel',
            ];
        }

        // PHP version check
        $php_version = phpversion();
        $php_min = '8.0';
        if ( version_compare( $php_version, $php_min, '<' ) ) {
            $result['alerts'][] = [
                'level'       => 'warning',
                'description' => "PHP {$php_version} esta abaixo da versao recomendada ({$php_min}+)",
                'evidence'    => "PHP {$php_version}",
                'action'      => "Atualizar PHP para {$php_min} ou superior",
            ];
        }

        // MySQL version check
        global $wpdb;
        $mysql_version = $wpdb->db_version();
        if ( version_compare( $mysql_version, '5.7', '<' ) ) {
            $result['alerts'][] = [
                'level'       => 'warning',
                'description' => "MySQL {$mysql_version} esta abaixo da versao recomendada (5.7+)",
                'evidence'    => "MySQL {$mysql_version}",
                'action'      => 'Atualizar MySQL para 5.7 ou superior',
            ];
        }

        // Settings
        $settings = get_option( 'wpcm_settings', [] );
        $inactive_whitelist = array_filter( array_map( 'trim', explode( "\n", $settings['inactive_plugins_whitelist'] ?? '' ) ) );

        // Plugin analysis
        $all_plugins = get_plugins();
        $active_plugins = get_option( 'active_plugins', [] );
        $plugin_updates = get_plugin_updates();

        foreach ( $all_plugins as $file => $data ) {
            $is_active = in_array( $file, $active_plugins, true );
            $has_update = isset( $plugin_updates[ $file ] );
            $latest_version = $has_update ? $plugin_updates[ $file ]->update->new_version : $data['Version'];

            $plugin_info = [
                'name'             => $data['Name'],
                'version'          => $data['Version'],
                'latest_version'   => $latest_version,
                'author'           => wp_strip_all_tags( $data['Author'] ?? '' ),
                'active'           => $is_active,
                'has_update'       => $has_update,
            ];

            $result['plugins'][] = $plugin_info;

            // Inactive plugin alert (skip whitelisted)
            if ( ! $is_active ) {
                $is_whitelisted = false;
                foreach ( $inactive_whitelist as $allowed ) {
                    if ( stripos( $data['Name'], $allowed ) !== false ) {
                        $is_whitelisted = true;
                        break;
                    }
                }
                if ( ! $is_whitelisted ) {
                    $result['alerts'][] = [
                        'level'       => 'warning',
                        'description' => "Plugin desativado ainda instalado: {$data['Name']}",
                        'evidence'    => "Plugin {$data['Name']} v{$data['Version']} esta desativado",
                        'action'      => 'Remover plugins desativados para reduzir superficie de ataque',
                    ];
                }
            }

            // Update available
            if ( $has_update ) {
                $result['alerts'][] = [
                    'level'       => 'info',
                    'description' => "Atualizacao disponivel: {$data['Name']} {$data['Version']} -> {$latest_version}",
                    'evidence'    => "Versao instalada: {$data['Version']}, disponivel: {$latest_version}",
                    'action'      => 'Atualizar plugin para a versao mais recente',
                ];
            }
        }

        // WPScan vulnerability check (if API key available)
        $wpscan_key = $settings['wpscan_api_key'] ?? '';
        if ( ! empty( $wpscan_key ) ) {
            $result = self::check_vulnerabilities( $result, $all_plugins, $wpscan_key );
        }

        $result['status'] = self::calc_status( $result['alerts'] );
        return $result;
    }

    private static function check_vulnerabilities( array $result, array $plugins, string $api_key ): array {
        foreach ( $plugins as $file => $data ) {
            $slug = dirname( $file );
            if ( $slug === '.' ) {
                $slug = str_replace( '.php', '', $file );
            }

            $response = wp_remote_get( "https://wpscan.com/api/v3/plugins/{$slug}", [
                'headers' => [ 'Authorization' => "Token token={$api_key}" ],
                'timeout' => 15,
            ] );

            if ( is_wp_error( $response ) ) {
                continue;
            }

            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( empty( $body[ $slug ]['vulnerabilities'] ) ) {
                continue;
            }

            foreach ( $body[ $slug ]['vulnerabilities'] as $vuln ) {
                $fixed_in = $vuln['fixed_in'] ?? null;

                // Only alert if vulnerability affects current version
                if ( $fixed_in && version_compare( $data['Version'], $fixed_in, '>=' ) ) {
                    continue;
                }

                $cvss = $vuln['cvss']['score'] ?? 0;
                $level = $cvss >= 7.0 ? 'critical' : 'warning';

                $result['alerts'][] = [
                    'level'       => $level,
                    'description' => "CVE encontrado em {$data['Name']}: " . ( $vuln['title'] ?? 'Vulnerabilidade conhecida' ),
                    'evidence'    => "CVSS: {$cvss}, Fixed in: " . ( $fixed_in ?? 'N/A' ),
                    'action'      => $fixed_in
                        ? "Atualizar {$data['Name']} para versao {$fixed_in} ou superior"
                        : "Considerar desativar {$data['Name']} ate correcao disponivel",
                ];
            }
        }

        return $result;
    }

    private static function calc_status( array $alerts ): string {
        foreach ( $alerts as $a ) {
            if ( $a['level'] === 'critical' ) return 'critical';
        }
        foreach ( $alerts as $a ) {
            if ( $a['level'] === 'warning' ) return 'warning';
        }
        return 'ok';
    }
}
