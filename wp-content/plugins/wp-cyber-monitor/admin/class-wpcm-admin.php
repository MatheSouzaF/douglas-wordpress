<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WPCM_Admin {

    public static function init(): void {
        add_action( 'admin_menu', [ self::class, 'add_menu' ] );
        add_action( 'admin_init', [ self::class, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue_assets' ] );
        add_action( 'wp_ajax_wpcm_run_scan', [ self::class, 'ajax_run_scan' ] );
        add_action( 'wp_ajax_wpcm_send_report', [ self::class, 'ajax_send_report' ] );
    }

    public static function add_menu(): void {
        add_menu_page(
            'WP Cyber Monitor',
            'Cyber Monitor',
            'manage_options',
            'wpcm-dashboard',
            [ self::class, 'render_dashboard' ],
            'dashicons-shield',
            80
        );

        add_submenu_page(
            'wpcm-dashboard',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'wpcm-dashboard',
            [ self::class, 'render_dashboard' ]
        );

        add_submenu_page(
            'wpcm-dashboard',
            'Configuracoes',
            'Configuracoes',
            'manage_options',
            'wpcm-settings',
            [ self::class, 'render_settings' ]
        );

        add_submenu_page(
            'wpcm-dashboard',
            'Historico',
            'Historico',
            'manage_options',
            'wpcm-history',
            [ self::class, 'render_history' ]
        );
    }

    public static function register_settings(): void {
        register_setting( 'wpcm_settings_group', 'wpcm_settings', [
            'sanitize_callback' => [ self::class, 'sanitize_settings' ],
        ] );
    }

    public static function sanitize_settings( $input ): array {
        $sanitized = [];
        $sanitized['site_url']            = esc_url_raw( $input['site_url'] ?? home_url() );
        $sanitized['site_type']           = sanitize_text_field( $input['site_type'] ?? 'institucional' );
        $sanitized['alert_emails']        = sanitize_textarea_field( $input['alert_emails'] ?? '' );
        $sanitized['scripts_whitelist']   = sanitize_textarea_field( $input['scripts_whitelist'] ?? '' );
        $sanitized['critical_plugins']    = sanitize_textarea_field( $input['critical_plugins'] ?? '' );
        $sanitized['inactive_plugins_whitelist'] = sanitize_textarea_field( $input['inactive_plugins_whitelist'] ?? '' );
        $sanitized['core_files_whitelist']      = sanitize_textarea_field( $input['core_files_whitelist'] ?? '' );
        $sanitized['wpscan_api_key']      = sanitize_text_field( $input['wpscan_api_key'] ?? '' );
        $sanitized['safe_browsing_api_key'] = sanitize_text_field( $input['safe_browsing_api_key'] ?? '' );
        $sanitized['scan_frequency']      = sanitize_text_field( $input['scan_frequency'] ?? 'daily' );

        $modules = $input['modules_enabled'] ?? [];
        $sanitized['modules_enabled'] = [
            'scripts'      => ! empty( $modules['scripts'] ),
            'plugins'      => ! empty( $modules['plugins'] ),
            'security'     => ! empty( $modules['security'] ),
            'compliance'   => ! empty( $modules['compliance'] ),
            'availability' => ! empty( $modules['availability'] ),
        ];

        return $sanitized;
    }

    public static function enqueue_assets( string $hook ): void {
        if ( ! str_contains( $hook, 'wpcm' ) ) return;

        wp_enqueue_style( 'wpcm-admin', WPCM_PLUGIN_URL . 'assets/css/admin.css', [], WPCM_VERSION );
        wp_enqueue_script( 'wpcm-admin', WPCM_PLUGIN_URL . 'assets/js/admin.js', [ 'jquery' ], WPCM_VERSION, true );
        wp_localize_script( 'wpcm-admin', 'wpcm', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'wpcm_nonce' ),
        ] );
    }

    public static function ajax_run_scan(): void {
        check_ajax_referer( 'wpcm_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permissao negada' );
        }

        $scan_type = sanitize_text_field( $_POST['scan_type'] ?? 'daily' );
        $report = WPCM_Scanner::run( $scan_type );
        wp_send_json_success( $report );
    }

    public static function ajax_send_report(): void {
        check_ajax_referer( 'wpcm_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permissao negada' );
        }

        // Get the last report or run a new scan
        $last   = WPCM_Report::get_last( 1 );
        $report = empty( $last )
            ? WPCM_Scanner::run( 'manual' )
            : json_decode( $last[0]['report_json'], true );

        $settings     = get_option( 'wpcm_settings', [] );
        $emails_raw   = $settings['alert_emails'] ?? get_option( 'admin_email' );
        $recipients   = array_filter( array_map( 'trim', explode( "\n", $emails_raw ) ) );
        $upload_dir   = wp_upload_dir();
        $upload_writable = wp_is_writable( $upload_dir['basedir'] );

        $sent = WPCM_Email::send_report( $report );

        if ( $sent ) {
            wp_send_json_success( 'Relatorio enviado com sucesso' );
        } else {
            $debug = [];
            $debug[] = empty( $recipients )
                ? 'Nenhum email configurado em Configuracoes > Emails para Alertas'
                : 'Destinatarios: ' . implode( ', ', $recipients );
            if ( ! $upload_writable ) {
                $debug[] = 'Diretorio de uploads sem permissao de escrita (necessario para anexo .md)';
            }
            $debug[] = 'Verifique se o WordPress consegue enviar emails (use um plugin SMTP)';

            wp_send_json_error( implode( ' | ', $debug ) );
        }
    }

    public static function render_dashboard(): void {
        $last_reports = WPCM_Report::get_last( 1 );
        $last = ! empty( $last_reports ) ? json_decode( $last_reports[0]['report_json'], true ) : null;
        ?>
        <div class="wrap wpcm-wrap">
            <h1>WP Cyber Monitor — Dashboard</h1>

            <div class="wpcm-actions">
                <button type="button" id="wpcm-run-daily" class="button button-primary" data-scan="daily">
                    Varredura Diaria
                </button>
                <button type="button" id="wpcm-run-weekly" class="button button-primary" data-scan="weekly">
                    Varredura Completa
                </button>
                <button type="button" id="wpcm-send-report" class="button button-secondary">
                    Enviar Relatorio por Email
                </button>
                <span id="wpcm-status" class="wpcm-status"></span>
            </div>

            <?php if ( $last ) : ?>
            <div class="wpcm-score-card">
                <div class="wpcm-score <?php echo $last['score_geral'] >= 80 ? 'score-good' : ( $last['score_geral'] >= 50 ? 'score-medium' : 'score-bad' ); ?>">
                    <?php echo esc_html( $last['score_geral'] ); ?>
                </div>
                <div class="wpcm-score-meta">
                    <p><strong>Score Geral</strong></p>
                    <p>Ultimo scan: <?php echo esc_html( $last['timestamp'] ); ?></p>
                    <p>Tipo: <?php echo esc_html( $last['scan_type'] ); ?></p>
                </div>
                <div class="wpcm-counters">
                    <div class="counter critical"><?php echo (int) ( $last['alert_count']['critical'] ?? 0 ); ?> Criticos</div>
                    <div class="counter warning"><?php echo (int) ( $last['alert_count']['warning'] ?? 0 ); ?> Avisos</div>
                    <div class="counter info"><?php echo (int) ( $last['alert_count']['info'] ?? 0 ); ?> Info</div>
                </div>
            </div>

            <?php
            // Index global alerts by module for accurate card counts
            $alerts_by_module = [];
            foreach ( $last['alerts'] ?? [] as $a ) {
                $mod_key = $a['module'] ?? '';
                $alerts_by_module[ $mod_key ][] = $a;
            }
            ?>
            <div class="wpcm-modules-grid">
                <?php foreach ( $last['modules'] ?? [] as $mod ) : ?>
                <?php
                $mod_key     = $mod['module'] ?? '';
                $mod_alerts  = $alerts_by_module[ $mod_key ] ?? [];
                $n_critical  = count( array_filter( $mod_alerts, fn( $a ) => $a['level'] === 'critical' ) );
                $n_warning   = count( array_filter( $mod_alerts, fn( $a ) => $a['level'] === 'warning' ) );
                $n_info      = count( array_filter( $mod_alerts, fn( $a ) => $a['level'] === 'info' ) );
                ?>
                <div class="wpcm-module-card status-<?php echo esc_attr( $mod['status'] ?? 'ok' ); ?>">
                    <h3><?php echo esc_html( $mod['label'] ?? $mod_key ); ?></h3>
                    <span class="badge"><?php echo esc_html( strtoupper( $mod['status'] ?? 'ok' ) ); ?></span>
                    <p>
                        <?php if ( $n_critical ) : ?><span style="color:#e74c3c;font-weight:bold"><?php echo $n_critical; ?> critico(s)</span> <?php endif; ?>
                        <?php if ( $n_warning ) : ?><span style="color:#f39c12"><?php echo $n_warning; ?> aviso(s)</span> <?php endif; ?>
                        <?php if ( $n_info ) : ?><span style="color:#3498db"><?php echo $n_info; ?> info</span><?php endif; ?>
                        <?php if ( ! $n_critical && ! $n_warning && ! $n_info ) : ?>Sem alertas<?php endif; ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>

            <h2>Alertas</h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width:80px">Nivel</th>
                        <th style="width:100px">Modulo</th>
                        <th>Descricao</th>
                        <th>Evidencia</th>
                        <th>Acao Recomendada</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $last['alerts'] ?? [] as $alert ) : ?>
                    <tr>
                        <td>
                            <?php
                            $badge_class = match( $alert['level'] ) {
                                'critical' => 'wpcm-badge-critical',
                                'warning'  => 'wpcm-badge-warning',
                                default    => 'wpcm-badge-info',
                            };
                            $badge_label = match( $alert['level'] ) {
                                'critical' => 'CRITICO',
                                'warning'  => 'AVISO',
                                default    => 'INFO',
                            };
                            ?>
                            <span class="wpcm-badge <?php echo $badge_class; ?>"><?php echo $badge_label; ?></span>
                        </td>
                        <td><?php echo esc_html( $alert['module'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $alert['description'] ?? '' ); ?></td>
                        <td style="color:#666;font-size:12px"><?php echo esc_html( $alert['evidence'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $alert['action'] ?? '' ); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else : ?>
            <div class="wpcm-empty">
                <p>Nenhum relatorio disponivel. Execute uma varredura para comecar.</p>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function render_settings(): void {
        $settings = get_option( 'wpcm_settings', [] );
        ?>
        <div class="wrap wpcm-wrap">
            <h1>WP Cyber Monitor — Configuracoes</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'wpcm_settings_group' ); ?>

                <table class="form-table">
                    <tr>
                        <th>URL do Site</th>
                        <td>
                            <input type="url" name="wpcm_settings[site_url]" value="<?php echo esc_attr( $settings['site_url'] ?? home_url() ); ?>" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th>Tipo do Site</th>
                        <td>
                            <select name="wpcm_settings[site_type]">
                                <?php
                                $types = [ 'institucional' => 'Institucional', 'ecommerce' => 'E-commerce', 'blog' => 'Blog', 'portal' => 'Portal', 'landing' => 'Landing Page' ];
                                foreach ( $types as $val => $label ) :
                                ?>
                                <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $settings['site_type'] ?? '', $val ); ?>><?php echo esc_html( $label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th>Emails para Alertas<br><small>Um por linha</small></th>
                        <td>
                            <textarea name="wpcm_settings[alert_emails]" rows="4" class="large-text"><?php echo esc_textarea( $settings['alert_emails'] ?? get_option( 'admin_email' ) ); ?></textarea>
                            <p class="description">Os relatorios serao enviados para estes emails. Um endereco por linha.</p>
                        </td>
                    </tr>
                    <tr>
                        <th>Whitelist de Scripts<br><small>Um por linha (ex: GTM-XXXXXXX)</small></th>
                        <td>
                            <textarea name="wpcm_settings[scripts_whitelist]" rows="4" class="large-text"><?php echo esc_textarea( $settings['scripts_whitelist'] ?? '' ); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th>Plugins Criticos<br><small>Um por linha</small></th>
                        <td>
                            <textarea name="wpcm_settings[critical_plugins]" rows="3" class="large-text"><?php echo esc_textarea( $settings['critical_plugins'] ?? '' ); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th>Plugins Desativados Permitidos<br><small>Um por linha (nome do plugin)</small></th>
                        <td>
                            <textarea name="wpcm_settings[inactive_plugins_whitelist]" rows="3" class="large-text"><?php echo esc_textarea( $settings['inactive_plugins_whitelist'] ?? '' ); ?></textarea>
                            <p class="description">Plugins que podem ficar desativados sem gerar alerta. Ex: Flamingo</p>
                        </td>
                    </tr>
                    <tr>
                        <th>Arquivos Core Modificados Permitidos<br><small>Um por linha (caminho relativo)</small></th>
                        <td>
                            <textarea name="wpcm_settings[core_files_whitelist]" rows="3" class="large-text"><?php echo esc_textarea( $settings['core_files_whitelist'] ?? '' ); ?></textarea>
                            <p class="description">Arquivos do core que foram modificados intencionalmente. Ex: wp-includes/version.php</p>
                        </td>
                    </tr>
                    <tr>
                        <th>WPScan API Key</th>
                        <td>
                            <input type="text" name="wpcm_settings[wpscan_api_key]" value="<?php echo esc_attr( $settings['wpscan_api_key'] ?? '' ); ?>" class="regular-text">
                            <p class="description">Para verificacao de CVEs em plugins. Obtenha em: wpscan.com</p>
                        </td>
                    </tr>
                    <tr>
                        <th>Google Safe Browsing API Key</th>
                        <td>
                            <input type="text" name="wpcm_settings[safe_browsing_api_key]" value="<?php echo esc_attr( $settings['safe_browsing_api_key'] ?? '' ); ?>" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th>Modulos Habilitados</th>
                        <td>
                            <?php
                            $modules = [
                                'scripts'      => 'Tags & Scripts (Rastreamento)',
                                'plugins'      => 'Plugins & Core WordPress',
                                'security'     => 'Seguranca & Headers HTTP',
                                'compliance'   => 'LGPD/GDPR & Consentimento',
                                'availability' => 'Disponibilidade & Integridade',
                            ];
                            $enabled = $settings['modules_enabled'] ?? [];
                            foreach ( $modules as $key => $label ) :
                            ?>
                            <label style="display:block;margin-bottom:5px">
                                <input type="checkbox" name="wpcm_settings[modules_enabled][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $enabled[ $key ] ) ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                </table>

                <?php submit_button( 'Salvar Configuracoes' ); ?>
            </form>
        </div>
        <?php
    }

    public static function render_history(): void {
        $reports = WPCM_Report::get_last( 20 );
        ?>
        <div class="wrap wpcm-wrap">
            <h1>WP Cyber Monitor — Historico de Relatorios</h1>

            <?php if ( empty( $reports ) ) : ?>
            <p>Nenhum relatorio encontrado.</p>
            <?php else : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Tipo</th>
                        <th>Score</th>
                        <th>Criticos</th>
                        <th>Avisos</th>
                        <th>Info</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $reports as $row ) : ?>
                    <tr>
                        <td><?php echo esc_html( $row['created_at'] ); ?></td>
                        <td><?php echo esc_html( $row['scan_type'] ); ?></td>
                        <td><strong><?php echo (int) $row['score_geral']; ?></strong>/100</td>
                        <td style="color:#e74c3c"><?php echo (int) $row['alert_count_critical']; ?></td>
                        <td style="color:#f39c12"><?php echo (int) $row['alert_count_warning']; ?></td>
                        <td style="color:#3498db"><?php echo (int) $row['alert_count_info']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <?php
    }
}
