<?php
/**
 * Адмін-панель плагіну Нова Пошта.
 *
 * Додає сторінку налаштувань у меню WooCommerce,
 * обробляє форму з nonce/sanitization/escaping.
 *
 * @package NovaPoshta
 */

defined( 'ABSPATH' ) || exit;

class NP_Admin {

    private const MENU_SLUG    = 'nova-poshta-settings';
    private const NONCE_ACTION = 'np_save_settings';
    private const NONCE_FIELD  = 'np_settings_nonce';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_menu' ] );
        add_action( 'admin_init', [ $this, 'handle_save' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );

        // Колонка ТТН у списку замовлень
        add_filter( 'manage_woocommerce_page_wc-orders_columns', [ $this, 'add_ttn_column' ] );
        add_action( 'manage_woocommerce_page_wc-orders_custom_column', [ $this, 'render_ttn_column' ], 10, 2 );
    }

    // ─── Меню ─────────────────────────────────────────────────────────────────

    public function add_menu(): void {
        add_submenu_page(
                'woocommerce',
                __( 'Нова Пошта — Налаштування', 'nova-poshta-shipping' ),
                __( 'Нова Пошта', 'nova-poshta-shipping' ),
                'manage_woocommerce',
                self::MENU_SLUG,
                [ $this, 'render_settings_page' ]
        );
    }

    // ─── Assets ───────────────────────────────────────────────────────────────

    public function enqueue_assets( string $hook ): void {
        if ( strpos( $hook, self::MENU_SLUG ) === false ) {
            return;
        }

        wp_enqueue_style(
                'np-admin',
                NP_SHIPPING_URL . 'assets/css/admin.css',
                [],
                NP_SHIPPING_VERSION
        );

        wp_enqueue_script(
                'np-admin',
                NP_SHIPPING_URL . 'assets/js/admin.js',
                [],
                NP_SHIPPING_VERSION,
                true
        );

        wp_localize_script( 'np-admin', 'npAdmin', [
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'restUrl' => esc_url_raw( rest_url( 'nova-poshta/v1' ) ),
                'nonce'   => wp_create_nonce( 'wp_rest' ),
                'i18n'    => [
                        'testSuccess' => __( '✓ API-ключ дійсний. З\'єднання успішне!', 'nova-poshta-shipping' ),
                        'testFail'    => __( '✗ Помилка з\'єднання: ', 'nova-poshta-shipping' ),
                        'testing'     => __( 'Перевірка…', 'nova-poshta-shipping' ),
                ],
        ] );
    }

    // ─── Збереження форми ─────────────────────────────────────────────────────

    public function handle_save(): void {
        if ( ! isset( $_POST['np_save_settings'] ) ) {
            return;
        }

        // Nonce перевірка
        if ( ! isset( $_POST[ self::NONCE_FIELD ] )
             || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION )
        ) {
            wp_die( esc_html__( 'Перевірку безпеки не пройдено.', 'nova-poshta-shipping' ) );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Недостатньо прав.', 'nova-poshta-shipping' ) );
        }

        $errors = $this->validate_settings( $_POST );

        if ( ! empty( $errors ) ) {
            set_transient( 'np_settings_errors', $errors, 60 );
            wp_safe_redirect( add_query_arg( 'page', self::MENU_SLUG, admin_url( 'admin.php' ) ) );
            exit;
        }

        // Sanitize & save
        update_option( 'np_api_key', sanitize_text_field( wp_unslash( $_POST['np_api_key'] ?? '' ) ) );
        update_option( 'np_city_sender_ref', sanitize_text_field( wp_unslash( $_POST['np_city_sender_ref'] ?? '' ) ) );
        update_option( 'np_webhook_secret', sanitize_text_field( wp_unslash( $_POST['np_webhook_secret'] ?? '' ) ) );
        update_option( 'np_log_level', sanitize_key( wp_unslash( $_POST['np_log_level'] ?? 'info' ) ) );
        update_option( 'np_debug_mode', isset( $_POST['np_debug_mode'] ) ? '1' : '0' );

        NP_Logger::info( 'Settings saved by user ' . get_current_user_id() );

        set_transient( 'np_settings_saved', true, 60 );
        wp_safe_redirect( add_query_arg( 'page', self::MENU_SLUG, admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Валідація даних форми налаштувань.
     *
     * @param array $post $_POST дані.
     *
     * @return array Масив повідомлень про помилки.
     */
    private function validate_settings( array $post ): array {
        $errors = [];

        $api_key = sanitize_text_field( $post['np_api_key'] ?? '' );
        if ( empty( $api_key ) ) {
            $errors[] = __( 'API-ключ є обов\'язковим полем.', 'nova-poshta-shipping' );
        } elseif ( strlen( $api_key ) < 32 ) {
            $errors[] = __( 'API-ключ має бути не менше 32 символів.', 'nova-poshta-shipping' );
        }

        $city_ref = sanitize_text_field( $post['np_city_sender_ref'] ?? '' );
        // Ref міста не є обов'язковим — можна заповнити пізніше

        $webhook_secret = sanitize_text_field( $post['np_webhook_secret'] ?? '' );
        if ( ! empty( $webhook_secret ) && strlen( $webhook_secret ) < 16 ) {
            $errors[] = __( 'Webhook-секрет має бути не менше 16 символів.', 'nova-poshta-shipping' );
        }

        $allowed_levels = [ 'debug', 'info', 'warning', 'error' ];
        $level          = sanitize_key( $post['np_log_level'] ?? '' );
        if ( $level && ! in_array( $level, $allowed_levels, true ) ) {
            $errors[] = __( 'Невірний рівень логування.', 'nova-poshta-shipping' );
        }

        return $errors;
    }

    // ─── Рендер сторінки ──────────────────────────────────────────────────────

    public function render_settings_page(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        // Вкладки
        $active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
        $tabs       = [
                'settings' => __( 'Налаштування', 'nova-poshta-shipping' ),
                'logs'     => __( 'Логи', 'nova-poshta-shipping' ),
                'info'     => __( 'Інформація', 'nova-poshta-shipping' ),
        ];

        $saved  = get_transient( 'np_settings_saved' );
        $errors = get_transient( 'np_settings_errors' );
        if ( $saved ) {
            delete_transient( 'np_settings_saved' );
        }
        if ( $errors ) {
            delete_transient( 'np_settings_errors' );
        }
        ?>
        <div class="wrap np-settings-wrap">
            <h1>
                <span class="dashicons dashicons-car"
                      style="font-size:28px;vertical-align:middle;margin-right:8px;"></span>
                <?php esc_html_e( 'Нова Пошта — Налаштування', 'nova-poshta-shipping' ); ?>
            </h1>

            <?php if ( $saved ) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Налаштування збережено.', 'nova-poshta-shipping' ); ?></p>
                </div>
            <?php endif; ?>

            <?php if ( $errors ) : ?>
                <div class="notice notice-error">
                    <ul>
                        <?php foreach ( (array) $errors as $err ) : ?>
                            <li><?php echo esc_html( $err ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <nav class="nav-tab-wrapper woo-nav-tab-wrapper">
                <?php foreach ( $tabs as $slug => $label ) : ?>
                    <a href="<?php echo esc_url( add_query_arg( [
                            'page' => self::MENU_SLUG,
                            'tab'  => $slug
                    ], admin_url( 'admin.php' ) ) ); ?>"
                       class="nav-tab <?php echo $active_tab === $slug ? 'nav-tab-active' : ''; ?>">
                        <?php echo esc_html( $label ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="np-tab-content">
                <?php
                match ( $active_tab ) {
                    'logs' => $this->render_logs_tab(),
                    'info' => $this->render_info_tab(),
                    default => $this->render_settings_tab(),
                };
                ?>
            </div>
        </div>
        <?php
    }

    // ─── Вкладка налаштувань ──────────────────────────────────────────────────

    private function render_settings_tab(): void {
        $api_key        = esc_attr( get_option( 'np_api_key', '' ) );
        $city_ref       = esc_attr( get_option( 'np_city_sender_ref', '' ) );
        $webhook_secret = esc_attr( get_option( 'np_webhook_secret', '' ) );
        $log_level      = esc_attr( get_option( 'np_log_level', 'info' ) );
        $debug_mode     = get_option( 'np_debug_mode', '0' ) === '1';
        $webhook_url    = esc_url( rest_url( 'nova-poshta/v1/webhook' ) );
        ?>
        <form method="post" action="" class="np-settings-form">
            <?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>

            <table class="form-table" role="presentation">
                <tbody>

                <!-- API ключ -->
                <tr>
                    <th scope="row">
                        <label for="np_api_key"><?php esc_html_e( 'API-ключ Нова Пошта', 'nova-poshta-shipping' ); ?>
                            <span class="required">*</span></label>
                    </th>
                    <td>
                        <input type="text" id="np_api_key" name="np_api_key"
                               value="<?php echo $api_key; ?>"
                               class="regular-text" autocomplete="off"
                               placeholder="xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"/>
                        <button type="button" id="np-test-api" class="button button-secondary" style="margin-left:8px;">
                            <?php esc_html_e( 'Перевірити з\'єднання', 'nova-poshta-shipping' ); ?>
                        </button>
                        <span id="np-test-result" style="margin-left:8px;"></span>
                        <p class="description">
                            <?php esc_html_e( 'Отримайте ключ у кабінеті', 'nova-poshta-shipping' ); ?>
                            <a href="https://my.novaposhta.ua/settings/index#apikeys" target="_blank" rel="noopener">my.novaposhta.ua</a>.
                        </p>
                    </td>
                </tr>

                <!-- Ref міста відправника -->
                <tr>
                    <th scope="row">
                        <label for="np_city_sender_ref"><?php esc_html_e( 'Ref міста відправника', 'nova-poshta-shipping' ); ?>
                            <span class="required">*</span></label>
                    </th>
                    <td>
                        <input type="text" id="np_city_sender_ref" name="np_city_sender_ref"
                               value="<?php echo $city_ref; ?>"
                               class="regular-text"
                               placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"/>
                        <p class="description"><?php esc_html_e( 'UUID міста відправника (знайдіть через API getCities).', 'nova-poshta-shipping' ); ?></p>
                    </td>
                </tr>

                <!-- Webhook secret -->
                <tr>
                    <th scope="row">
                        <label for="np_webhook_secret"><?php esc_html_e( 'Webhook-секрет', 'nova-poshta-shipping' ); ?></label>
                    </th>
                    <td>
                        <input type="password" id="np_webhook_secret" name="np_webhook_secret"
                               value="<?php echo $webhook_secret; ?>"
                               class="regular-text" autocomplete="new-password"/>
                        <button type="button" id="np-gen-secret" class="button button-secondary"
                                style="margin-left:8px;">
                            <?php esc_html_e( 'Згенерувати', 'nova-poshta-shipping' ); ?>
                        </button>
                        <p class="description">
                            <?php esc_html_e( 'Секрет для верифікації webhook-запитів (HMAC-SHA256). Вкажіть цей же секрет у налаштуваннях НП.', 'nova-poshta-shipping' ); ?>
                        </p>
                        <p class="description np-webhook-url">
                            <strong><?php esc_html_e( 'Webhook URL:', 'nova-poshta-shipping' ); ?></strong>
                            <code><?php echo $webhook_url; ?></code>
                            <button type="button" class="button-link np-copy-url"
                                    data-clipboard="<?php echo $webhook_url; ?>">
                                <?php esc_html_e( 'Копіювати', 'nova-poshta-shipping' ); ?>
                            </button>
                        </p>
                    </td>
                </tr>

                <!-- Рівень логів -->
                <tr>
                    <th scope="row">
                        <label for="np_log_level"><?php esc_html_e( 'Рівень логування', 'nova-poshta-shipping' ); ?></label>
                    </th>
                    <td>
                        <select id="np_log_level" name="np_log_level">
                            <?php foreach ( [ 'debug', 'info', 'warning', 'error' ] as $lvl ) : ?>
                                <option value="<?php echo esc_attr( $lvl ); ?>" <?php selected( $log_level, $lvl ); ?>>
                                    <?php echo esc_html( ucfirst( $lvl ) ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>

                <!-- Debug mode -->
                <tr>
                    <th scope="row"><?php esc_html_e( 'Режим налагодження', 'nova-poshta-shipping' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="np_debug_mode" value="1" <?php checked( $debug_mode ); ?> />
                            <?php esc_html_e( 'Увімкнути детальне логування', 'nova-poshta-shipping' ); ?>
                        </label>
                    </td>
                </tr>

                </tbody>
            </table>

            <p class="submit">
                <button type="submit" name="np_save_settings" class="button button-primary">
                    <?php esc_html_e( 'Зберегти налаштування', 'nova-poshta-shipping' ); ?>
                </button>
            </p>
        </form>
        <?php
    }

    // ─── Вкладка логів ────────────────────────────────────────────────────────

    private function render_logs_tab(): void {
        // Очищення логів
        if ( isset( $_POST['np_clear_logs'] )
             && isset( $_POST['_wpnonce'] )
             && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'np_clear_logs' )
             && current_user_can( 'manage_woocommerce' )
        ) {
            NP_Logger::clear_all();
            echo '<div class="notice notice-success"><p>' . esc_html__( 'Логи очищено.', 'nova-poshta-shipping' ) . '</p></div>';
        }

        $level    = isset( $_GET['np_log_filter'] ) ? sanitize_key( wp_unslash( $_GET['np_log_filter'] ) ) : '';
        $page     = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
        $per_page = 30;

        $result = NP_Logger::get_logs( $per_page, $page, $level );
        $items  = $result['items'];
        $total  = $result['total'];
        $pages  = ceil( $total / $per_page );

        $level_colors = [
                'debug'   => '#666',
                'info'    => '#0a7227',
                'warning' => '#b45309',
                'error'   => '#b91c1c',
        ];
        ?>
        <div class="np-logs-toolbar">
            <form method="get" style="display:inline-flex;gap:8px;align-items:center;">
                <input type="hidden" name="page" value="nova-poshta-settings"/>
                <input type="hidden" name="tab" value="logs"/>
                <select name="np_log_filter">
                    <option value=""><?php esc_html_e( 'Усі рівні', 'nova-poshta-shipping' ); ?></option>
                    <?php foreach ( [ 'debug', 'info', 'warning', 'error' ] as $lvl ) : ?>
                        <option value="<?php echo esc_attr( $lvl ); ?>" <?php selected( $level, $lvl ); ?>>
                            <?php echo esc_html( ucfirst( $lvl ) ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button"><?php esc_html_e( 'Фільтр', 'nova-poshta-shipping' ); ?></button>
            </form>

            <form method="post" style="display:inline-block;margin-left:12px;">
                <?php wp_nonce_field( 'np_clear_logs' ); ?>
                <button type="submit" name="np_clear_logs" class="button button-link-delete"
                        onclick="return confirm('<?php esc_attr_e( 'Видалити всі логи?', 'nova-poshta-shipping' ); ?>')">
                    <?php esc_html_e( 'Очистити все', 'nova-poshta-shipping' ); ?>
                </button>
            </form>

            <span style="margin-left:auto;color:#666;">
				<?php printf(
                /* translators: %d: total count */
                        esc_html__( 'Всього записів: %d', 'nova-poshta-shipping' ),
                        (int) $total
                ); ?>
			</span>
        </div>

        <table class="widefat striped np-logs-table">
            <thead>
            <tr>
                <th style="width:160px;"><?php esc_html_e( 'Дата/Час', 'nova-poshta-shipping' ); ?></th>
                <th style="width:80px;"><?php esc_html_e( 'Рівень', 'nova-poshta-shipping' ); ?></th>
                <th><?php esc_html_e( 'Повідомлення', 'nova-poshta-shipping' ); ?></th>
                <th><?php esc_html_e( 'Контекст', 'nova-poshta-shipping' ); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php if ( empty( $items ) ) : ?>
                <tr>
                    <td colspan="4"
                        style="text-align:center;"><?php esc_html_e( 'Записів немає.', 'nova-poshta-shipping' ); ?></td>
                </tr>
            <?php else : ?>
                <?php foreach ( $items as $row ) :
                    $color = $level_colors[ $row['level'] ] ?? '#333';
                    ?>
                    <tr>
                        <td><code><?php echo esc_html( $row['created_at'] ); ?></code></td>
                        <td>
                            <strong style="color:<?php echo esc_attr( $color ); ?>;"><?php echo esc_html( strtoupper( $row['level'] ) ); ?></strong>
                        </td>
                        <td><?php echo esc_html( $row['message'] ); ?></td>
                        <td>
                            <?php if ( $row['context'] ) : ?>
                                <details>
                                    <summary><?php esc_html_e( 'Деталі', 'nova-poshta-shipping' ); ?></summary>
                                    <pre style="max-width:400px;overflow:auto;"><?php echo esc_html( $row['context'] ); ?></pre>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>

        <?php if ( $pages > 1 ) :
            echo paginate_links( [
                    'base'      => add_query_arg( 'paged', '%#%' ),
                    'format'    => '',
                    'current'   => $page,
                    'total'     => $pages,
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
            ] );
        endif; ?>
        <?php
    }

    // ─── Вкладка інформації ───────────────────────────────────────────────────

    private function render_info_tab(): void {
        ?>
        <table class="form-table">
            <tr>
                <th><?php esc_html_e( 'Версія плагіну', 'nova-poshta-shipping' ); ?></th>
                <td><code><?php echo esc_html( NP_SHIPPING_VERSION ); ?></code></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Webhook URL', 'nova-poshta-shipping' ); ?></th>
                <td><code><?php echo esc_url( rest_url( 'nova-poshta/v1/webhook' ) ); ?></code></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'API Міста (GET)', 'nova-poshta-shipping' ); ?></th>
                <td><code><?php echo esc_url( rest_url( 'nova-poshta/v1/cities?query=Київ' ) ); ?></code></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'PHP', 'nova-poshta-shipping' ); ?></th>
                <td><code><?php echo esc_html( PHP_VERSION ); ?></code></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'WordPress', 'nova-poshta-shipping' ); ?></th>
                <td><code><?php echo esc_html( get_bloginfo( 'version' ) ); ?></code></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'WooCommerce', 'nova-poshta-shipping' ); ?></th>
                <td><code><?php echo esc_html( defined( 'WC_VERSION' ) ? WC_VERSION : 'N/A' ); ?></code></td>
            </tr>
        </table>
        <?php
    }

    // ─── Колонка ТТН у замовленнях ────────────────────────────────────────────

    public function add_ttn_column( array $columns ): array {
        $new = [];
        foreach ( $columns as $key => $label ) {
            $new[ $key ] = $label;
            if ( 'order_status' === $key ) {
                $new['np_ttn'] = __( 'ТТН НП', 'nova-poshta-shipping' );
            }
        }

        return $new;
    }

    public function render_ttn_column( string $column, WC_Order $order ): void {
        if ( 'np_ttn' !== $column ) {
            return;
        }

        $ttn = $order->get_meta( '_np_ttn' );
        if ( $ttn ) {
            printf(
                    '<a href="https://novaposhta.ua/tracking/?cargo_number=%s" target="_blank" rel="noopener">%s</a>',
                    esc_attr( $ttn ),
                    esc_html( $ttn )
            );
        } else {
            echo '<span class="na">&mdash;</span>';
        }
    }
}

