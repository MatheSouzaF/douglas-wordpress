<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Email {

    public static function send_report( array $report, array $recipients = [] ): bool {
        if ( empty( $recipients ) ) {
            $settings = get_option( 'wpcm_settings', [] );
            $emails_raw = $settings['alert_emails'] ?? get_option( 'admin_email' );
            $recipients = array_filter( array_map( 'trim', explode( "\n", $emails_raw ) ) );
        }

        if ( empty( $recipients ) ) {
            return false;
        }

        $score = $report['score_geral'] ?? 0;
        $critical = $report['alert_count']['critical'] ?? 0;
        $site = wp_parse_url( $report['site_url'] ?? home_url(), PHP_URL_HOST );

        $subject = sprintf(
            '[WP Cyber Monitor] %s — Score: %d/100%s',
            $site,
            $score,
            $critical > 0 ? " — {$critical} ALERTA(S) CRITICO(S)" : ''
        );

        $html = WPCM_Report::to_html( $report );

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: WP Cyber Monitor <' . get_option( 'admin_email' ) . '>',
        ];

        // Attach Markdown report (optional — skipped if uploads dir is not writable)
        $attachments = [];
        $md_path = null;
        $upload_dir = wp_upload_dir();
        if ( wp_is_writable( $upload_dir['basedir'] ) ) {
            $md_content = WPCM_Report::to_markdown( $report );
            $md_path = $upload_dir['basedir'] . '/wpcm-relatorio-' . gmdate( 'Y-m-d-His' ) . '.md';
            if ( file_put_contents( $md_path, $md_content ) !== false ) {
                $attachments[] = $md_path;
            } else {
                $md_path = null;
            }
        }

        $sent = wp_mail( $recipients, $subject, $html, $headers, $attachments );

        // Clean up temp file
        if ( $md_path ) {
            @unlink( $md_path );
        }

        return $sent;
    }
}
