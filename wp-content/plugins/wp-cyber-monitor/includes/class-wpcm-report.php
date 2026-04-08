<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Report {

    public static function to_html( array $report ): string {
        $score = $report['score_geral'] ?? 0;
        $score_color = $score >= 80 ? '#27ae60' : ( $score >= 50 ? '#f39c12' : '#e74c3c' );
        $site_url = esc_html( $report['site_url'] ?? '' );
        $timestamp = esc_html( $report['timestamp'] ?? '' );

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8">';
        $html .= '<style>';
        $html .= 'body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;margin:0;padding:20px;background:#f5f5f5;color:#333}';
        $html .= '.container{max-width:800px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.1)}';
        $html .= '.header{background:#1a1a2e;color:#fff;padding:30px;text-align:center}';
        $html .= '.header h1{margin:0 0 5px;font-size:24px}';
        $html .= '.score{display:inline-block;width:80px;height:80px;border-radius:50%;line-height:80px;font-size:28px;font-weight:bold;margin:15px 0}';
        $html .= '.section{padding:20px 30px;border-bottom:1px solid #eee}';
        $html .= '.section h2{font-size:18px;margin:0 0 15px;color:#1a1a2e}';
        $html .= '.alert{padding:10px 15px;margin:8px 0;border-radius:4px;font-size:14px}';
        $html .= '.alert-critical{background:#fde8e8;border-left:4px solid #e74c3c;color:#c0392b}';
        $html .= '.alert-warning{background:#fff8e1;border-left:4px solid #f39c12;color:#e67e22}';
        $html .= '.alert-info{background:#e8f4fd;border-left:4px solid #3498db;color:#2980b9}';
        $html .= '.module-badge{display:inline-block;background:#eee;padding:2px 8px;border-radius:3px;font-size:11px;margin-right:8px;text-transform:uppercase}';
        $html .= '.action{font-size:12px;color:#666;margin-top:4px}';
        $html .= '.footer{padding:20px 30px;text-align:center;color:#999;font-size:12px}';
        $html .= 'table{width:100%;border-collapse:collapse;margin:10px 0}';
        $html .= 'th,td{padding:8px 12px;text-align:left;border-bottom:1px solid #eee;font-size:13px}';
        $html .= 'th{background:#f8f9fa;font-weight:600}';
        $html .= '</style></head><body>';

        // Header
        $html .= '<div class="container">';
        $html .= '<div class="header">';
        $html .= '<h1>WP Cyber Monitor</h1>';
        $html .= "<p>{$site_url} &mdash; {$timestamp}</p>";
        $html .= "<div class=\"score\" style=\"background:{$score_color};color:#fff\">{$score}</div>";
        $html .= '<p>Score Geral de Seguranca</p>';
        $html .= '</div>';

        // Executive Summary
        $counts = $report['alert_count'] ?? [];
        $html .= '<div class="section">';
        $html .= '<h2>Resumo Executivo</h2>';
        $html .= '<table>';
        $html .= '<tr><td>Alertas Criticos</td><td style="color:#e74c3c;font-weight:bold">' . ( $counts['critical'] ?? 0 ) . '</td></tr>';
        $html .= '<tr><td>Avisos</td><td style="color:#f39c12;font-weight:bold">' . ( $counts['warning'] ?? 0 ) . '</td></tr>';
        $html .= '<tr><td>Informativos</td><td style="color:#3498db;font-weight:bold">' . ( $counts['info'] ?? 0 ) . '</td></tr>';
        $html .= '<tr><td>Modulos analisados</td><td>' . count( $report['modules'] ?? [] ) . '</td></tr>';
        $html .= '</table>';
        $html .= '</div>';

        // Alerts grouped by responsibility then severity
        $infra_modules = [ 'security', 'availability' ];

        $responsibility_groups = [
            'wordpress' => [ 'label' => 'WordPress', 'badge_bg' => '#21759b', 'badge_label' => 'WordPress' ],
            'infra'     => [ 'label' => 'Infraestrutura / Servidor', 'badge_bg' => '#8e44ad', 'badge_label' => 'Infra' ],
        ];

        $html .= '<style>.resp-badge{display:inline-block;padding:2px 8px;border-radius:3px;font-size:11px;font-weight:bold;color:#fff;margin-right:6px;vertical-align:middle}</style>';

        $alert_classes = [
            'critical' => 'alert-critical',
            'warning'  => 'alert-warning',
            'info'     => 'alert-info',
        ];

        foreach ( $responsibility_groups as $resp_key => $resp_config ) {
            $resp_alerts = array_filter(
                $report['alerts'] ?? [],
                fn( $a ) => $resp_key === 'infra'
                    ? in_array( $a['module'] ?? '', $infra_modules, true )
                    : ! in_array( $a['module'] ?? '', $infra_modules, true )
            );

            if ( empty( $resp_alerts ) ) continue;

            $html .= '<div class="section">';
            $html .= "<h2>{$resp_config['label']}</h2>";

            foreach ( $resp_alerts as $alert ) {
                $level  = $alert['level'] ?? 'info';
                $module = esc_html( $alert['module'] ?? '' );
                $desc   = esc_html( $alert['description'] ?? '' );
                $action = esc_html( $alert['action'] ?? '' );
                $css    = $alert_classes[ $level ] ?? 'alert-info';

                $evidence = esc_html( $alert['evidence'] ?? '' );

                $html .= "<div class=\"alert {$css}\">";
                $html .= "<span class=\"resp-badge\" style=\"background:{$resp_config['badge_bg']}\">{$resp_config['badge_label']}</span>";
                $html .= "<span class=\"module-badge\">{$module}</span> {$desc}";
                if ( $evidence ) {
                    $html .= "<div class=\"action\" style=\"color:#555\">Evidencia: {$evidence}</div>";
                }
                if ( $action ) {
                    $html .= "<div class=\"action\">Acao: {$action}</div>";
                }
                $html .= '</div>';
            }

            $html .= '</div>';
        }

        // Module scores
        $html .= '<div class="section">';
        $html .= '<h2>Score por Modulo</h2>';
        $html .= '<table><tr><th>Modulo</th><th>Status</th></tr>';
        foreach ( $report['modules'] ?? [] as $mod ) {
            $status = $mod['status'] ?? 'ok';
            $status_label = match( $status ) {
                'critical' => '<span style="color:#e74c3c">CRITICO</span>',
                'warning'  => '<span style="color:#f39c12">AVISO</span>',
                'error'    => '<span style="color:#e74c3c">ERRO</span>',
                default    => '<span style="color:#27ae60">OK</span>',
            };
            $label = esc_html( $mod['label'] ?? $mod['module'] ?? '' );
            $html .= "<tr><td>{$label}</td><td>{$status_label}</td></tr>";
        }
        $html .= '</table></div>';

        // Footer
        $html .= '<div class="footer">';
        $html .= 'WP Cyber Monitor v' . WPCM_VERSION . ' &mdash; Gerado automaticamente &mdash; Dzigual';
        $html .= '</div></div></body></html>';

        return $html;
    }

    public static function to_markdown( array $report ): string {
        $score = $report['score_geral'] ?? 0;
        $site  = $report['site_url'] ?? '';
        $date  = $report['timestamp'] ?? '';
        $counts = $report['alert_count'] ?? [];

        $md  = "# WP Cyber Monitor — Relatorio de Alertas\n\n";
        $md .= "- **Site:** {$site}\n";
        $md .= "- **Data:** {$date}\n";
        $md .= "- **Score Geral:** {$score}/100\n";
        $md .= "- **Criticos:** " . ( $counts['critical'] ?? 0 ) . " | **Avisos:** " . ( $counts['warning'] ?? 0 ) . " | **Info:** " . ( $counts['info'] ?? 0 ) . "\n\n";
        $md .= "---\n\n";

        // Alerts grouped by responsibility then severity
        $infra_modules = [ 'security', 'availability' ];

        $responsibility_groups = [
            'wordpress' => [ 'icon' => '🔵', 'title' => 'WordPress' ],
            'infra'     => [ 'icon' => '🟣', 'title' => 'Infraestrutura / Servidor' ],
        ];

        $level_icons = [ 'critical' => '🔴', 'warning' => '🟡', 'info' => '⚪' ];

        foreach ( $responsibility_groups as $resp_key => $resp_config ) {
            $resp_alerts = array_filter(
                $report['alerts'] ?? [],
                fn( $a ) => $resp_key === 'infra'
                    ? in_array( $a['module'] ?? '', $infra_modules, true )
                    : ! in_array( $a['module'] ?? '', $infra_modules, true )
            );

            if ( empty( $resp_alerts ) ) continue;

            $md .= "## {$resp_config['icon']} {$resp_config['title']}\n\n";

            $i = 1;
            foreach ( $resp_alerts as $alert ) {
                $level    = $alert['level'] ?? 'info';
                $module   = strtoupper( $alert['module'] ?? '' );
                $desc     = $alert['description'] ?? '';
                $evidence = $alert['evidence'] ?? '';
                $action   = $alert['action'] ?? '';
                $icon     = $level_icons[ $level ] ?? '⚪';

                $md .= "### {$i}. {$icon} [{$module}] {$desc}\n\n";

                if ( $evidence ) {
                    $md .= "**Evidencia:** {$evidence}\n\n";
                }

                if ( $action ) {
                    $md .= "**Como corrigir:** {$action}\n\n";
                }

                $md .= "---\n\n";
                $i++;
            }
        }

        // Module status summary
        $md .= "## Status por Modulo\n\n";
        $md .= "| Modulo | Status |\n";
        $md .= "|--------|--------|\n";
        foreach ( $report['modules'] ?? [] as $mod ) {
            $label  = $mod['label'] ?? $mod['module'] ?? '';
            $status = strtoupper( $mod['status'] ?? 'ok' );
            $icon   = match( $mod['status'] ?? 'ok' ) {
                'critical' => '🔴',
                'warning'  => '🟡',
                'error'    => '🔴',
                default    => '🟢',
            };
            $md .= "| {$label} | {$icon} {$status} |\n";
        }

        $md .= "\n---\n\n";
        $md .= "*Gerado automaticamente por WP Cyber Monitor v" . WPCM_VERSION . " — Dzigual*\n";

        return $md;
    }

    public static function to_json( array $report ): string {
        return wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
    }

    public static function get_last( int $count = 1 ): array {
        global $wpdb;
        $table = $wpdb->prefix . 'wpcm_reports';

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d",
                $count
            ),
            ARRAY_A
        );

        return $results ?: [];
    }
}
