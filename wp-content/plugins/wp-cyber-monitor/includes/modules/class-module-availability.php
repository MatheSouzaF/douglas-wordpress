<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Module_Availability {

    public static function scan(): array {
        $settings = get_option( 'wpcm_settings', [] );
        $site_url = $settings['site_url'] ?? home_url();
        $domain   = wp_parse_url( $site_url, PHP_URL_HOST );

        $result = [
            'module'  => 'availability',
            'label'   => 'Disponibilidade & Integridade',
            'status'  => 'ok',
            'uptime'  => [],
            'dns'     => [],
            'alerts'  => [],
        ];

        // Uptime / response time check
        $start = microtime( true );
        $response = wp_remote_get( $site_url, [
            'timeout'    => 30,
            'user-agent' => 'WP Cyber Monitor/' . WPCM_VERSION,
        ] );
        $response_time = round( ( microtime( true ) - $start ) * 1000 );

        if ( is_wp_error( $response ) ) {
            $result['alerts'][] = self::alert(
                'critical',
                'Site inacessivel: ' . $response->get_error_message(),
                "URL: {$site_url}",
                'Verificar servidor e DNS imediatamente'
            );
            $result['uptime'] = [ 'accessible' => false, 'response_time_ms' => null ];
            $result['status'] = 'critical';
            return $result;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $result['uptime'] = [
            'accessible'       => $status_code >= 200 && $status_code < 400,
            'status_code'      => $status_code,
            'response_time_ms' => $response_time,
        ];

        if ( $status_code >= 400 ) {
            $result['alerts'][] = self::alert(
                'critical',
                "Site retornando erro HTTP {$status_code}",
                "Response time: {$response_time}ms",
                'Investigar causa do erro no servidor'
            );
        } elseif ( $response_time > 5000 ) {
            $result['alerts'][] = self::alert(
                'warning',
                "Tempo de resposta elevado: {$response_time}ms",
                "Meta: < 2000ms",
                'Investigar performance do servidor'
            );
        }

        // DNS Records check
        if ( $domain ) {
            $dns_types = [ DNS_A, DNS_CNAME, DNS_MX, DNS_TXT ];
            $dns_labels = [ DNS_A => 'A', DNS_CNAME => 'CNAME', DNS_MX => 'MX', DNS_TXT => 'TXT' ];

            foreach ( $dns_types as $type ) {
                $records = @dns_get_record( $domain, $type );
                if ( $records ) {
                    $result['dns'][ $dns_labels[ $type ] ] = $records;
                }
            }

            // SPF check
            $has_spf = false;
            $has_dmarc = false;
            $txt_records = $result['dns']['TXT'] ?? [];
            foreach ( $txt_records as $record ) {
                $txt = $record['txt'] ?? '';
                if ( str_starts_with( $txt, 'v=spf1' ) ) $has_spf = true;
            }

            // DMARC check (on _dmarc subdomain)
            $dmarc_records = @dns_get_record( "_dmarc.{$domain}", DNS_TXT );
            if ( $dmarc_records ) {
                foreach ( $dmarc_records as $record ) {
                    if ( str_starts_with( $record['txt'] ?? '', 'v=DMARC1' ) ) {
                        $has_dmarc = true;
                    }
                }
            }

            if ( ! $has_spf ) {
                $result['alerts'][] = self::alert( 'warning', 'Registro SPF nao encontrado no DNS', "Dominio: {$domain}", 'Configurar registro SPF para protecao de email' );
            }
            if ( ! $has_dmarc ) {
                $result['alerts'][] = self::alert( 'warning', 'Registro DMARC nao encontrado', "Dominio: _dmarc.{$domain}", 'Configurar DMARC para protecao contra email spoofing' );
            }
        }

        // Sitemap check
        $sitemap_url = $site_url . '/sitemap.xml';
        $sitemap_response = wp_remote_get( $sitemap_url, [ 'timeout' => 10 ] );
        if ( is_wp_error( $sitemap_response ) || wp_remote_retrieve_response_code( $sitemap_response ) !== 200 ) {
            $result['alerts'][] = self::alert(
                'warning',
                'sitemap.xml nao encontrado ou inacessivel',
                "URL: {$sitemap_url}",
                'Gerar e disponibilizar sitemap.xml'
            );
        }

        // Robots.txt check
        $robots_url = $site_url . '/robots.txt';
        $robots_response = wp_remote_get( $robots_url, [ 'timeout' => 10 ] );
        if ( ! is_wp_error( $robots_response ) && wp_remote_retrieve_response_code( $robots_response ) === 200 ) {
            $robots_content = wp_remote_retrieve_body( $robots_response );
            // Check for overly restrictive rules
            if ( str_contains( $robots_content, 'Disallow: /' ) && ! str_contains( $robots_content, 'Disallow: /wp-admin' ) ) {
                if ( preg_match( '/Disallow:\s*\/\s*$/m', $robots_content ) ) {
                    $result['alerts'][] = self::alert(
                        'critical',
                        'robots.txt bloqueando todos os crawlers (Disallow: /)',
                        'Conteudo do robots.txt bloqueia indexacao completa',
                        'Corrigir robots.txt para permitir indexacao das paginas publicas'
                    );
                }
            }
        } else {
            $result['alerts'][] = self::alert( 'info', 'robots.txt nao encontrado', "URL: {$robots_url}", 'Considerar criar robots.txt' );
        }

        // Google Safe Browsing check
        $safe_browsing = self::check_safe_browsing( $site_url, $settings );
        if ( $safe_browsing === false ) {
            $result['alerts'][] = self::alert(
                'critical',
                'Site pode estar listado em blacklist de malware',
                'Google Safe Browsing retornou alerta',
                'Investigar e remover malware imediatamente'
            );
        }

        // WordPress core file integrity (skip whitelisted files)
        $core_integrity = self::check_core_integrity();
        $core_whitelist = array_filter( array_map( 'trim', explode( "\n", $settings['core_files_whitelist'] ?? '' ) ) );
        $core_integrity = array_filter( $core_integrity, function ( $file ) use ( $core_whitelist ) {
            foreach ( $core_whitelist as $allowed ) {
                if ( str_contains( $file, $allowed ) ) {
                    return false;
                }
            }
            return true;
        } );
        if ( ! empty( $core_integrity ) ) {
            $result['alerts'][] = self::alert(
                'warning',
                'Arquivos do core WordPress modificados: ' . count( $core_integrity ) . ' arquivo(s)',
                'Arquivos: ' . implode( ', ', array_slice( $core_integrity, 0, 5 ) ),
                'Verificar se as modificacoes sao legitimas ou sinal de comprometimento'
            );
        }

        $result['status'] = self::calc_status( $result['alerts'] );
        return $result;
    }

    private static function check_safe_browsing( string $url, array $settings ): ?bool {
        $api_key = $settings['safe_browsing_api_key'] ?? '';
        if ( empty( $api_key ) ) return null;

        $response = wp_remote_post(
            "https://safebrowsing.googleapis.com/v4/threatMatches:find?key={$api_key}",
            [
                'headers' => [ 'Content-Type' => 'application/json' ],
                'body'    => wp_json_encode( [
                    'client'     => [ 'clientId' => 'wp-cyber-monitor', 'clientVersion' => WPCM_VERSION ],
                    'threatInfo' => [
                        'threatTypes'      => [ 'MALWARE', 'SOCIAL_ENGINEERING', 'UNWANTED_SOFTWARE' ],
                        'platformTypes'    => [ 'ANY_PLATFORM' ],
                        'threatEntryTypes' => [ 'URL' ],
                        'threatEntries'    => [ [ 'url' => $url ] ],
                    ],
                ] ),
                'timeout' => 10,
            ]
        );

        if ( is_wp_error( $response ) ) return null;

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        return empty( $body['matches'] );
    }

    private static function check_core_integrity(): array {
        $modified = [];
        $version = get_bloginfo( 'version' );

        // Check key core files via checksums API
        $response = wp_remote_get( "https://api.wordpress.org/core/checksums/1.0/?version={$version}&locale=en_US", [
            'timeout' => 10,
        ] );

        if ( is_wp_error( $response ) ) return [];

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        $checksums = $body['checksums'] ?? [];

        // Only check critical files
        $critical_files = [ 'wp-login.php', 'wp-includes/version.php', 'wp-includes/pluggable.php' ];
        foreach ( $critical_files as $file ) {
            if ( ! isset( $checksums[ $file ] ) ) continue;

            $full_path = ABSPATH . $file;
            if ( ! file_exists( $full_path ) ) continue;

            $actual_md5 = md5_file( $full_path );
            if ( $actual_md5 !== $checksums[ $file ] ) {
                $modified[] = $file;
            }
        }

        return $modified;
    }

    private static function alert( string $level, string $description, string $evidence = '', string $action = '' ): array {
        return compact( 'level', 'description', 'evidence', 'action' );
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
