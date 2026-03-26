<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Module_Security {

    private const REQUIRED_HEADERS = [
        'Content-Security-Policy',
        'X-Frame-Options',
        'X-Content-Type-Options',
        'Referrer-Policy',
        'Permissions-Policy',
        'Strict-Transport-Security',
    ];

    public static function scan(): array {
        $settings = get_option( 'wpcm_settings', [] );
        $site_url = $settings['site_url'] ?? home_url();

        $result = [
            'module'  => 'security',
            'label'   => 'Seguranca & Headers HTTP',
            'status'  => 'ok',
            'headers' => [],
            'ssl'     => [],
            'alerts'  => [],
        ];

        // HTTP Headers check
        $response = wp_remote_head( $site_url, [
            'timeout'    => 15,
            'user-agent' => 'WP Cyber Monitor/' . WPCM_VERSION,
        ] );

        if ( is_wp_error( $response ) ) {
            $result['alerts'][] = self::alert( 'critical', 'Nao foi possivel acessar o site: ' . $response->get_error_message() );
            $result['status'] = 'critical';
            return $result;
        }

        $headers = wp_remote_retrieve_headers( $response );
        $headers_array = $headers instanceof \WpOrg\Requests\Utility\CaseInsensitiveDictionary
            ? $headers->getAll()
            : (array) $headers;

        foreach ( self::REQUIRED_HEADERS as $header ) {
            $found = false;
            foreach ( $headers_array as $key => $val ) {
                if ( strtolower( $key ) === strtolower( $header ) ) {
                    $found = true;
                    $result['headers'][ $header ] = is_array( $val ) ? implode( ', ', $val ) : $val;
                    break;
                }
            }
            if ( ! $found ) {
                $level = ( $header === 'Content-Security-Policy' ) ? 'warning' : 'info';
                $result['alerts'][] = self::alert(
                    $level,
                    "Header de seguranca ausente: {$header}",
                    'Header nao encontrado na resposta HTTP',
                    "Configurar {$header} no servidor web ou via plugin de seguranca"
                );
            }
        }

        // SSL Certificate check
        $ssl_info = self::check_ssl( $site_url );
        $result['ssl'] = $ssl_info;

        if ( ! $ssl_info['valid'] ) {
            $result['alerts'][] = self::alert(
                'critical',
                'Certificado SSL invalido ou expirado',
                $ssl_info['error'] ?? 'Certificado nao validou',
                'Renovar certificado SSL imediatamente'
            );
        } elseif ( $ssl_info['days_remaining'] < 14 ) {
            $result['alerts'][] = self::alert(
                'critical',
                "SSL expirando em {$ssl_info['days_remaining']} dias",
                "Expira em: {$ssl_info['expires']}",
                'Renovar certificado SSL urgentemente'
            );
        } elseif ( $ssl_info['days_remaining'] < 30 ) {
            $result['alerts'][] = self::alert(
                'warning',
                "SSL expirando em {$ssl_info['days_remaining']} dias",
                "Expira em: {$ssl_info['expires']}",
                'Agendar renovacao do certificado SSL'
            );
        }

        // Sensitive files exposure
        $sensitive_paths = [
            '/wp-config.php'       => 'critical',
            '/.env'                => 'critical',
            '/debug.log'           => 'warning',
            '/wp-content/debug.log'=> 'warning',
        ];

        foreach ( $sensitive_paths as $path => $level ) {
            if ( self::is_accessible( $site_url . $path ) ) {
                $result['alerts'][] = self::alert(
                    $level,
                    "Arquivo sensivel acessivel publicamente: {$path}",
                    "URL: {$site_url}{$path} retornou 200",
                    'Bloquear acesso ao arquivo via .htaccess ou configuracao do servidor'
                );
            }
        }

        // xmlrpc.php check
        if ( self::is_accessible( $site_url . '/xmlrpc.php' ) ) {
            $result['alerts'][] = self::alert(
                'critical',
                'xmlrpc.php exposto sem protecao',
                "URL: {$site_url}/xmlrpc.php acessivel",
                'Desabilitar xmlrpc.php via plugin ou .htaccess'
            );
        }

        // User enumeration check
        $users_response = wp_remote_get( $site_url . '/wp-json/wp/v2/users', [
            'timeout' => 10,
        ] );
        if ( ! is_wp_error( $users_response ) ) {
            $status_code = wp_remote_retrieve_response_code( $users_response );
            if ( $status_code === 200 ) {
                $result['alerts'][] = self::alert(
                    'warning',
                    'Enumeracao de usuarios via REST API habilitada',
                    '/wp-json/wp/v2/users retornou 200',
                    'Restringir acesso ao endpoint de usuarios da REST API'
                );
            }
        }

        // WordPress version exposure
        $html_response = wp_remote_get( $site_url, [ 'timeout' => 15 ] );
        if ( ! is_wp_error( $html_response ) ) {
            $html = wp_remote_retrieve_body( $html_response );
            if ( preg_match( '/content="WordPress\s+[\d.]+"/i', $html ) ||
                 preg_match( '/<meta\s+name="generator"\s+content="WordPress/i', $html ) ) {
                $result['alerts'][] = self::alert(
                    'warning',
                    'Versao do WordPress exposta no HTML (meta generator)',
                    'Tag meta generator encontrada',
                    'Remover meta tag generator do WordPress'
                );
            }
        }

        // WAF detection
        $waf_indicators = [ 'wordfence', 'sucuri', 'cloudflare' ];
        $has_waf = false;
        foreach ( $headers_array as $key => $val ) {
            $val_str = is_array( $val ) ? implode( ' ', $val ) : (string) $val;
            foreach ( $waf_indicators as $waf ) {
                if ( stripos( $key, $waf ) !== false || stripos( $val_str, $waf ) !== false ) {
                    $has_waf = true;
                    break 2;
                }
            }
        }
        if ( ! $has_waf ) {
            $result['alerts'][] = self::alert(
                'info',
                'Nenhum WAF detectado nos headers (Wordfence, Cloudflare, Sucuri)',
                'Headers HTTP analisados',
                'Considerar implementar um Web Application Firewall'
            );
        }

        $result['status'] = self::calc_status( $result['alerts'] );
        return $result;
    }

    private static function check_ssl( string $url ): array {
        $host = wp_parse_url( $url, PHP_URL_HOST );
        if ( ! $host ) {
            return [ 'valid' => false, 'error' => 'Host invalido' ];
        }

        $context = stream_context_create( [
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer'       => true,
                'verify_peer_name'  => true,
            ],
        ] );

        $stream = @stream_socket_client(
            "ssl://{$host}:443",
            $errno,
            $errstr,
            10,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ( ! $stream ) {
            return [ 'valid' => false, 'error' => $errstr ?: 'Conexao SSL falhou' ];
        }

        $params = stream_context_get_params( $stream );
        fclose( $stream );

        $cert = openssl_x509_parse( $params['options']['ssl']['peer_certificate'] ?? '' );
        if ( ! $cert ) {
            return [ 'valid' => false, 'error' => 'Nao foi possivel parsear o certificado' ];
        }

        $expires = $cert['validTo_time_t'] ?? 0;
        $days_remaining = max( 0, (int) floor( ( $expires - time() ) / 86400 ) );

        return [
            'valid'          => $expires > time(),
            'issuer'         => $cert['issuer']['O'] ?? $cert['issuer']['CN'] ?? 'Desconhecido',
            'expires'        => gmdate( 'Y-m-d H:i:s', $expires ),
            'days_remaining' => $days_remaining,
        ];
    }

    private static function is_accessible( string $url ): bool {
        $response = wp_remote_head( $url, [
            'timeout'     => 5,
            'redirection' => 0,
        ] );

        if ( is_wp_error( $response ) ) {
            return false;
        }

        return wp_remote_retrieve_response_code( $response ) === 200;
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
