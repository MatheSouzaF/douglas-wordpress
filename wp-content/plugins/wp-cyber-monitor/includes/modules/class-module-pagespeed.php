<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Module_Pagespeed {

    private const THRESHOLDS = [
        'lcp'  => [ 'good' => 2500, 'poor' => 4000 ],
        'inp'  => [ 'good' => 200, 'poor' => 500 ],
        'cls'  => [ 'good' => 0.1, 'poor' => 0.25 ],
        'ttfb' => [ 'good' => 600, 'poor' => 1500 ],
        'fcp'  => [ 'good' => 1800, 'poor' => 3000 ],
    ];

    public static function scan(): array {
        $settings = get_option( 'wpcm_settings', [] );
        $api_key  = $settings['pagespeed_api_key'] ?? '';
        $site_url = $settings['site_url'] ?? home_url();

        $result = [
            'module'       => 'pagespeed',
            'label'        => 'Google PageSpeed & Core Web Vitals',
            'status'       => 'ok',
            'mobile'       => [],
            'desktop'      => [],
            'alerts'       => [],
            'history_diff' => [],
        ];

        if ( empty( $api_key ) ) {
            $result['status'] = 'warning';
            $result['alerts'][] = [
                'level'       => 'warning',
                'description' => 'PageSpeed Insights API key nao configurada',
                'evidence'    => '',
                'action'      => 'Configurar a API key do Google PageSpeed nas configuracoes do plugin',
            ];
            return $result;
        }

        foreach ( [ 'mobile', 'desktop' ] as $strategy ) {
            $data = self::fetch_psi( $site_url, $strategy, $api_key );
            if ( $data === null ) {
                $result['alerts'][] = [
                    'level'       => 'warning',
                    'description' => "Falha ao obter dados do PageSpeed ({$strategy})",
                    'evidence'    => '',
                    'action'      => 'Verificar API key e conectividade',
                ];
                continue;
            }

            $result[ $strategy ] = $data;

            // Score check
            $score = $data['score'] ?? 0;
            if ( $score < 50 && $strategy === 'mobile' ) {
                $result['alerts'][] = [
                    'level'       => 'critical',
                    'description' => "Score Mobile abaixo de 50: {$score}/100",
                    'evidence'    => "PageSpeed Score Mobile: {$score}",
                    'action'      => 'Otimizar performance mobile urgentemente - impacto direto em SEO e UX',
                ];
            }

            // CWV checks
            foreach ( self::THRESHOLDS as $metric => $limits ) {
                $value = $data['metrics'][ $metric ] ?? null;
                if ( $value === null ) continue;

                if ( $value > $limits['poor'] ) {
                    $level = ( $metric === 'cls' && $value > 0.25 ) ? 'warning' : 'warning';
                    $result['alerts'][] = [
                        'level'       => $level,
                        'description' => strtoupper( $metric ) . " acima do limiar ({$strategy}): {$value}",
                        'evidence'    => "Meta: < {$limits['good']}, Atual: {$value}",
                        'action'      => 'Otimizar ' . strtoupper( $metric ),
                    ];
                }
            }

            // Opportunities
            foreach ( ( $data['opportunities'] ?? [] ) as $opp ) {
                $result['alerts'][] = [
                    'level'       => 'info',
                    'description' => "[{$strategy}] {$opp['title']}",
                    'evidence'    => $opp['savings'] ?? '',
                    'action'      => $opp['description'] ?? '',
                ];
            }
        }

        // Historical comparison
        $result['history_diff'] = self::compare_history( $result );

        $result['status'] = self::calc_status( $result['alerts'] );
        return $result;
    }

    private static function fetch_psi( string $url, string $strategy, string $api_key ): ?array {
        $api_url = add_query_arg( [
            'url'      => $url,
            'strategy' => $strategy,
            'key'      => $api_key,
            'category' => 'performance',
        ], 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed' );

        $response = wp_remote_get( $api_url, [ 'timeout' => 60 ] );

        if ( is_wp_error( $response ) ) {
            return null;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( empty( $body['lighthouseResult'] ) ) {
            return null;
        }

        $lhr = $body['lighthouseResult'];
        $audits = $lhr['audits'] ?? [];

        $metrics = [
            'lcp'  => self::extract_metric( $audits, 'largest-contentful-paint' ),
            'inp'  => self::extract_metric( $audits, 'interaction-to-next-paint' ),
            'cls'  => self::extract_metric_value( $audits, 'cumulative-layout-shift' ),
            'ttfb' => self::extract_metric( $audits, 'server-response-time' ),
            'fcp'  => self::extract_metric( $audits, 'first-contentful-paint' ),
        ];

        $score = (int) round( ( $lhr['categories']['performance']['score'] ?? 0 ) * 100 );

        // Extract opportunities
        $opportunities = [];
        foreach ( $audits as $id => $audit ) {
            if ( ( $audit['details']['type'] ?? '' ) === 'opportunity' && ( $audit['score'] ?? 1 ) < 1 ) {
                $opportunities[] = [
                    'title'       => $audit['title'] ?? $id,
                    'description' => $audit['description'] ?? '',
                    'savings'     => $audit['displayValue'] ?? '',
                ];
            }
        }

        return [
            'score'         => $score,
            'metrics'       => $metrics,
            'opportunities' => $opportunities,
        ];
    }

    private static function extract_metric( array $audits, string $key ): ?float {
        return isset( $audits[ $key ]['numericValue'] )
            ? round( $audits[ $key ]['numericValue'], 1 )
            : null;
    }

    private static function extract_metric_value( array $audits, string $key ): ?float {
        return isset( $audits[ $key ]['numericValue'] )
            ? round( $audits[ $key ]['numericValue'], 4 )
            : null;
    }

    private static function compare_history( array $current ): array {
        global $wpdb;
        $table = $wpdb->prefix . 'wpcm_reports';

        $last = $wpdb->get_var(
            "SELECT report_json FROM {$table} ORDER BY created_at DESC LIMIT 1"
        );

        if ( ! $last ) return [];

        $last_report = json_decode( $last, true );
        $last_ps = null;
        foreach ( ( $last_report['modules'] ?? [] ) as $mod ) {
            if ( ( $mod['module'] ?? '' ) === 'pagespeed' ) {
                $last_ps = $mod;
                break;
            }
        }

        if ( ! $last_ps ) return [];

        $diff = [];
        foreach ( [ 'mobile', 'desktop' ] as $strategy ) {
            $old_score = $last_ps[ $strategy ]['score'] ?? null;
            $new_score = $current[ $strategy ]['score'] ?? null;
            if ( $old_score !== null && $new_score !== null ) {
                $diff[ $strategy ] = [
                    'old_score' => $old_score,
                    'new_score' => $new_score,
                    'change'    => $new_score - $old_score,
                ];
            }
        }

        return $diff;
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
