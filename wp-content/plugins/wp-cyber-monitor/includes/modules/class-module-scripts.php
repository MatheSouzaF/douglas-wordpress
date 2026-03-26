<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Module_Scripts {

    public static function scan(): array {
        $settings  = get_option( 'wpcm_settings', [] );
        $site_url  = $settings['site_url'] ?? home_url();
        $whitelist = array_filter( array_map( 'trim', explode( "\n", $settings['scripts_whitelist'] ?? '' ) ) );

        $result = [
            'module'  => 'scripts',
            'label'   => 'Tags & Scripts (Rastreamento)',
            'status'  => 'ok',
            'scripts' => [],
            'alerts'  => [],
        ];

        $response = wp_remote_get( $site_url, [
            'timeout'    => 30,
            'user-agent' => 'WP Cyber Monitor/' . WPCM_VERSION,
        ] );

        if ( is_wp_error( $response ) ) {
            $result['status'] = 'error';
            $result['alerts'][] = self::alert( 'critical', 'Nao foi possivel acessar o site para varredura de scripts: ' . $response->get_error_message() );
            return $result;
        }

        $html = wp_remote_retrieve_body( $response );
        $scripts = self::extract_scripts( $html );
        $result['scripts'] = $scripts;

        // Check each script against whitelist
        foreach ( $scripts as $script ) {
            $src = $script['src'] ?? '';
            if ( empty( $src ) && ! empty( $script['inline'] ) ) {
                if ( $script['obfuscated'] ) {
                    $result['alerts'][] = self::alert(
                        'critical',
                        'Script inline com codigo potencialmente ofuscado detectado',
                        'Posicao: ' . $script['position'],
                        'Verificar se o script e legitimo e autorizado'
                    );
                }
                continue;
            }

            $domain = wp_parse_url( $src, PHP_URL_HOST );
            $site_domain = wp_parse_url( $site_url, PHP_URL_HOST );

            // Skip same-domain scripts
            if ( $domain === $site_domain ) {
                continue;
            }

            // Check whitelist
            $is_whitelisted = false;
            foreach ( $whitelist as $allowed ) {
                if ( str_contains( $src, $allowed ) ) {
                    $is_whitelisted = true;
                    break;
                }
            }

            if ( ! $is_whitelisted && $domain ) {
                $result['alerts'][] = self::alert(
                    'critical',
                    "Script de dominio externo nao listado na whitelist: {$domain}",
                    "Src: {$src}",
                    'Verificar se o script e autorizado e adicionar a whitelist ou remover'
                );
            }

            // Check async/defer
            if ( ! $script['async'] && ! $script['defer'] ) {
                $result['alerts'][] = self::alert(
                    'warning',
                    "Script sem atributo defer/async bloqueando renderizacao",
                    "Src: {$src}",
                    'Adicionar defer ou async ao script'
                );
            }
        }

        // Detect duplicates (Meta Pixel, GA4, etc.)
        $src_counts = [];
        foreach ( $scripts as $s ) {
            if ( ! empty( $s['src'] ) ) {
                foreach ( [ 'fbevents.js', 'gtag/js', 'gtm.js', 'analytics.js' ] as $known ) {
                    if ( str_contains( $s['src'], $known ) ) {
                        $src_counts[ $known ] = ( $src_counts[ $known ] ?? 0 ) + 1;
                    }
                }
            }
        }
        foreach ( $src_counts as $script_name => $count ) {
            if ( $count > 1 ) {
                $result['alerts'][] = self::alert(
                    'warning',
                    "Script duplicado detectado: {$script_name} ({$count}x)",
                    "Encontrado {$count} instancias",
                    'Remover instancias duplicadas para evitar dados duplicados e impacto em performance'
                );
            }
        }

        // Check GTM presence
        $has_gtm = false;
        foreach ( $scripts as $s ) {
            if ( ! empty( $s['src'] ) && str_contains( $s['src'], 'gtm.js' ) ) {
                $has_gtm = true;
                break;
            }
        }
        if ( ! $has_gtm && str_contains( $html, 'googletagmanager.com' ) === false ) {
            $result['alerts'][] = self::alert(
                'info',
                'Google Tag Manager nao detectado no site',
                'Nenhuma tag GTM encontrada no HTML',
                'Considerar implementar GTM para gerenciamento centralizado de tags'
            );
        }

        $result['alerts'][] = self::alert( 'info', 'Inventario completo atualizado: ' . count( $scripts ) . ' scripts encontrados' );
        $result['status'] = self::calc_status( $result['alerts'] );

        return $result;
    }

    private static function extract_scripts( string $html ): array {
        $scripts = [];

        // Extract <script> tags
        if ( preg_match_all( '/<script([^>]*)>(.*?)<\/script>/si', $html, $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $match ) {
                $attrs = $match[1];
                $content = trim( $match[2] );

                $src = '';
                if ( preg_match( '/src=["\']([^"\']+)["\']/', $attrs, $src_match ) ) {
                    $src = $src_match[1];
                }

                // Determine position
                $pos_in_html = strpos( $html, $match[0] );
                $head_end = stripos( $html, '</head>' );
                $position = ( $head_end !== false && $pos_in_html < $head_end ) ? 'head' : 'body';

                $script_data = [
                    'src'        => $src,
                    'async'      => (bool) preg_match( '/\basync\b/i', $attrs ),
                    'defer'      => (bool) preg_match( '/\bdefer\b/i', $attrs ),
                    'position'   => $position,
                    'inline'     => empty( $src ) && ! empty( $content ),
                    'obfuscated' => false,
                ];

                // Check for obfuscation patterns in inline scripts
                if ( $script_data['inline'] ) {
                    $script_data['obfuscated'] = (
                        preg_match( '/eval\s*\(/', $content ) ||
                        preg_match( '/\\\\x[0-9a-f]{2}/i', $content ) ||
                        preg_match( '/fromCharCode/i', $content ) ||
                        ( strlen( $content ) > 500 && substr_count( $content, ' ' ) < 10 )
                    );
                }

                $scripts[] = $script_data;
            }
        }

        return $scripts;
    }

    private static function alert( string $level, string $description, string $evidence = '', string $action = '' ): array {
        return [
            'level'       => $level,
            'description' => $description,
            'evidence'    => $evidence,
            'action'      => $action,
        ];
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
