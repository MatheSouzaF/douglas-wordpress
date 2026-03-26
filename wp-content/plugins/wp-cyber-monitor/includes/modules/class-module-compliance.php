<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Module_Compliance {

    public static function scan(): array {
        $settings = get_option( 'wpcm_settings', [] );
        $site_url = $settings['site_url'] ?? home_url();

        $result = [
            'module'  => 'compliance',
            'label'   => 'Conformidade LGPD/GDPR & Consentimento',
            'status'  => 'ok',
            'cookies' => [],
            'alerts'  => [],
        ];

        $response = wp_remote_get( $site_url, [
            'timeout'    => 30,
            'user-agent' => 'WP Cyber Monitor/' . WPCM_VERSION,
        ] );

        if ( is_wp_error( $response ) ) {
            $result['status'] = 'error';
            $result['alerts'][] = self::alert( 'critical', 'Nao foi possivel acessar o site: ' . $response->get_error_message() );
            return $result;
        }

        $html = wp_remote_retrieve_body( $response );
        $cookies = wp_remote_retrieve_cookies( $response );

        // Cookie banner detection
        $banner_patterns = [
            'cookie-consent', 'cookie-banner', 'cookie-notice', 'cookie-law',
            'gdpr', 'lgpd', 'consent-banner', 'CookieConsent', 'cookieyes',
            'onetrust', 'termly', 'iubenda', 'cookiebot',
        ];

        $has_banner = false;
        foreach ( $banner_patterns as $pattern ) {
            if ( stripos( $html, $pattern ) !== false ) {
                $has_banner = true;
                break;
            }
        }

        if ( ! $has_banner ) {
            $result['alerts'][] = self::alert(
                'critical',
                'Banner de cookies/consentimento nao detectado',
                'Nenhum padrao de banner de cookies encontrado no HTML',
                'Implementar banner de consentimento de cookies conforme LGPD/GDPR'
            );
        }

        // Cookies set BEFORE consent (on first page load)
        $tracking_cookies = [];
        foreach ( $cookies as $cookie ) {
            $name = $cookie->name;
            $domain = $cookie->domain ?? '';

            // Known tracking cookies
            $is_tracking = (
                str_starts_with( $name, '_ga' ) ||
                str_starts_with( $name, '_gid' ) ||
                str_starts_with( $name, '_fbp' ) ||
                str_starts_with( $name, '_fbc' ) ||
                str_starts_with( $name, '_gcl' ) ||
                str_contains( $name, 'hotjar' ) ||
                str_contains( $name, '_hjSession' ) ||
                str_contains( $name, 'clarity' )
            );

            $cookie_info = [
                'name'     => $name,
                'domain'   => $domain,
                'duration' => $cookie->expires ? gmdate( 'Y-m-d', $cookie->expires ) : 'session',
                'tracking' => $is_tracking,
            ];

            $result['cookies'][] = $cookie_info;

            if ( $is_tracking ) {
                $tracking_cookies[] = $name;
            }
        }

        if ( ! empty( $tracking_cookies ) ) {
            $result['alerts'][] = self::alert(
                'critical',
                'Cookies de rastreamento setados antes do consentimento do usuario',
                'Cookies: ' . implode( ', ', $tracking_cookies ),
                'Configurar CMP para bloquear cookies de rastreamento ate o consentimento explicito'
            );
        }

        // Tracking scripts loading without consent check
        $scripts_before_consent = [];
        $tracking_domains = [
            'google-analytics.com', 'googletagmanager.com', 'facebook.net',
            'connect.facebook.net', 'hotjar.com', 'clarity.ms', 'tiktok.com',
        ];

        if ( preg_match_all( '/<script[^>]*src=["\']([^"\']+)["\'][^>]*>/i', $html, $matches ) ) {
            foreach ( $matches[1] as $src ) {
                foreach ( $tracking_domains as $domain ) {
                    if ( str_contains( $src, $domain ) ) {
                        // Check if the script is wrapped in a consent check
                        $pos = strpos( $html, $src );
                        $context = substr( $html, max( 0, $pos - 500 ), 500 );
                        if ( stripos( $context, 'consent' ) === false &&
                             stripos( $context, 'cookie' ) === false ) {
                            $scripts_before_consent[] = $src;
                        }
                    }
                }
            }
        }

        if ( ! empty( $scripts_before_consent ) ) {
            $result['alerts'][] = self::alert(
                'critical',
                'Scripts de rastreamento potencialmente carregando sem consentimento',
                'Scripts: ' . implode( ', ', array_map( fn( $s ) => wp_parse_url( $s, PHP_URL_HOST ), $scripts_before_consent ) ),
                'Integrar scripts de rastreamento ao CMP/GTM com consentimento obrigatorio'
            );
        }

        // Privacy policy check
        $privacy_page_id = (int) get_option( 'wp_page_for_privacy_policy', 0 );
        if ( ! $privacy_page_id || get_post_status( $privacy_page_id ) !== 'publish' ) {
            $result['alerts'][] = self::alert(
                'warning',
                'Politica de privacidade nao configurada ou nao publicada no WordPress',
                'wp_page_for_privacy_policy: ' . $privacy_page_id,
                'Configurar e publicar uma pagina de politica de privacidade'
            );
        }

        // Check for forms without data treatment notice
        if ( preg_match_all( '/<form[^>]*>.*?<\/form>/si', $html, $form_matches ) ) {
            foreach ( $form_matches[0] as $form ) {
                $has_consent_notice = (
                    stripos( $form, 'privacidade' ) !== false ||
                    stripos( $form, 'privacy' ) !== false ||
                    stripos( $form, 'lgpd' ) !== false ||
                    stripos( $form, 'dados pessoais' ) !== false ||
                    stripos( $form, 'consent' ) !== false
                );

                if ( ! $has_consent_notice && preg_match( '/<input[^>]*type=["\'](?:email|tel|text)["\']/i', $form ) ) {
                    $result['alerts'][] = self::alert(
                        'warning',
                        'Formulario detectado sem aviso de tratamento de dados',
                        'Formulario coletando dados pessoais sem referencia a politica de privacidade',
                        'Adicionar checkbox ou texto informando sobre tratamento de dados pessoais'
                    );
                    break; // Only alert once
                }
            }
        }

        $result['status'] = self::calc_status( $result['alerts'] );
        return $result;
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
