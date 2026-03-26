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

        // Alerts by severity
        $alert_groups = [
            'critical' => [ 'label' => 'Alertas Criticos', 'class' => 'alert-critical' ],
            'warning'  => [ 'label' => 'Avisos', 'class' => 'alert-warning' ],
            'info'     => [ 'label' => 'Informativos', 'class' => 'alert-info' ],
        ];

        foreach ( $alert_groups as $level => $config ) {
            $alerts = array_filter( $report['alerts'] ?? [], fn( $a ) => $a['level'] === $level );
            if ( empty( $alerts ) ) continue;

            $html .= '<div class="section">';
            $html .= "<h2>{$config['label']}</h2>";

            foreach ( $alerts as $alert ) {
                $module = esc_html( $alert['module'] ?? '' );
                $desc = esc_html( $alert['description'] ?? '' );
                $action = esc_html( $alert['action'] ?? '' );

                $html .= "<div class=\"alert {$config['class']}\">";
                $html .= "<span class=\"module-badge\">{$module}</span> {$desc}";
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

        // Alerts grouped by severity
        $groups = [
            'critical' => [ 'icon' => '🔴', 'title' => 'ALERTAS CRITICOS — Acao Imediata' ],
            'warning'  => [ 'icon' => '🟡', 'title' => 'AVISOS — Atencao Necessaria' ],
            'info'     => [ 'icon' => '🔵', 'title' => 'INFORMATIVOS' ],
        ];

        foreach ( $groups as $level => $config ) {
            $alerts = array_filter( $report['alerts'] ?? [], fn( $a ) => $a['level'] === $level );
            if ( empty( $alerts ) ) continue;

            $md .= "## {$config['icon']} {$config['title']}\n\n";

            $i = 1;
            foreach ( $alerts as $alert ) {
                $module = strtoupper( $alert['module'] ?? '' );
                $desc   = $alert['description'] ?? '';
                $evidence = $alert['evidence'] ?? '';
                $action = $alert['action'] ?? '';

                $md .= "### {$i}. [{$module}] {$desc}\n\n";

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
