<?php
/**
 * Plugin Name:       Nova Poshta Shipping for WooCommerce
 * Description:       Інтеграція служби доставки Нова Пошта з WooCommerce. Автоматичний розрахунок вартості доставки, webhooks для синхронізації статусів, логування подій.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nova-poshta-shipping
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 *
 * @package NovaPoshta
 */

defined( 'ABSPATH' ) || exit;

// ─── Константи ────────────────────────────────────────────────────────────────
define( 'NP_SHIPPING_VERSION', '1.0.0' );
define( 'NP_SHIPPING_FILE',    __FILE__ );
define( 'NP_SHIPPING_PATH',    plugin_dir_path( __FILE__ ) );
define( 'NP_SHIPPING_URL',     plugin_dir_url( __FILE__ ) );
define( 'NP_SHIPPING_SLUG',    'nova_poshta_shipping' );

// ─── Автозавантаження класів ──────────────────────────────────────────────────
spl_autoload_register( static function ( string $class ): void {
	$map = [
		'NP_Shipping_Method' => NP_SHIPPING_PATH . 'includes/class-np-shipping-method.php',
		'NP_API'             => NP_SHIPPING_PATH . 'includes/class-np-api.php',
		'NP_Logger'          => NP_SHIPPING_PATH . 'includes/class-np-logger.php',
		'NP_Webhook'         => NP_SHIPPING_PATH . 'includes/class-np-webhook.php',
		'NP_Admin'           => NP_SHIPPING_PATH . 'admin/class-np-admin.php',
	];

	if ( isset( $map[ $class ] ) ) {
		require_once $map[ $class ];
	}
} );

// ─── Перевірка залежностей ────────────────────────────────────────────────────
register_activation_hook( NP_SHIPPING_FILE, 'np_shipping_activate' );
function np_shipping_activate(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		deactivate_plugins( plugin_basename( NP_SHIPPING_FILE ) );
		wp_die(
			esc_html__( 'Nova Poshta Shipping вимагає активного плагіну WooCommerce.', 'nova-poshta-shipping' ),
			esc_html__( 'Помилка активації', 'nova-poshta-shipping' ),
			[ 'back_link' => true ]
		);
	}

	// Створюємо таблицю логів
	NP_Logger::create_table();

	// Встановлюємо версію для майбутніх міграцій
	update_option( 'np_shipping_db_version', NP_SHIPPING_VERSION );
}

register_deactivation_hook( NP_SHIPPING_FILE, 'np_shipping_deactivate' );
function np_shipping_deactivate(): void {
	// Видаляємо заплановані задачі
	wp_clear_scheduled_hook( 'np_shipping_cleanup_logs' );
}

// ─── Ініціалізація ────────────────────────────────────────────────────────────
add_action( 'plugins_loaded', 'np_shipping_init', 11 );
function np_shipping_init(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', static function (): void {
			echo '<div class="notice notice-error"><p>'
				. esc_html__( 'Nova Poshta Shipping: для роботи плагіну необхідний WooCommerce.', 'nova-poshta-shipping' )
				. '</p></div>';
		} );
		return;
	}

	load_plugin_textdomain( 'nova-poshta-shipping', false, dirname( plugin_basename( NP_SHIPPING_FILE ) ) . '/languages' );

	// Реєструємо метод доставки
	add_filter( 'woocommerce_shipping_methods', 'np_shipping_register_method' );

	// Поля checkout — блочний (WC 8.6+) або класичний
	if ( function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
		add_action( 'woocommerce_init', 'np_shipping_register_block_checkout_fields' );
	}

	// Підключення скриптів на frontend checkout
	add_action( 'wp_enqueue_scripts', 'np_shipping_enqueue_checkout_scripts' );

	// Адмін-панель
	if ( is_admin() ) {
		new NP_Admin();
	}

	// Webhook-ендпоінт
	new NP_Webhook();

	// Заплановане очищення старих логів (раз на добу)
	if ( ! wp_next_scheduled( 'np_shipping_cleanup_logs' ) ) {
		wp_schedule_event( time(), 'daily', 'np_shipping_cleanup_logs' );
	}
	add_action( 'np_shipping_cleanup_logs', [ NP_Logger::class, 'cleanup_old_logs' ] );
}

/**
 * Реєструємо власний метод доставки у WooCommerce.
 *
 * @param array $methods Список методів доставки.
 * @return array
 */
function np_shipping_register_method( array $methods ): array {
	$methods[ NP_SHIPPING_SLUG ] = 'NP_Shipping_Method';
	return $methods;
}

/**
 * Реєструємо поля для блочного checkout (WC 8.6+).
 */
function np_shipping_register_block_checkout_fields(): void {
	woocommerce_register_additional_checkout_field( [
		'id'       => 'np-shipping/city',
		'label'    => __( 'Місто (Нова Пошта)', 'nova-poshta-shipping' ),
		'location' => 'order',
		'type'     => 'text',
		'required' => false,
	] );

	woocommerce_register_additional_checkout_field( [
		'id'       => 'np-shipping/warehouse',
		'label'    => __( 'Відділення / Поштомат', 'nova-poshta-shipping' ),
		'location' => 'order',
		'type'     => 'text',
		'required' => false,
	] );
}

/**
 * Підключаємо checkout.js тільки на сторінці оформлення замовлення.
 */
function np_shipping_enqueue_checkout_scripts(): void {
	if ( ! is_checkout() ) {
		return;
	}

	wp_enqueue_script(
		'np-checkout',
		NP_SHIPPING_URL . 'assets/js/checkout.js',
		[ 'jquery' ],
		(string) filemtime( NP_SHIPPING_PATH . 'assets/js/checkout.js' ),
		true
	);

	wp_localize_script( 'np-checkout', 'npCheckout', [
		'restUrl' => esc_url_raw( rest_url( 'nova-poshta/v1' ) ),
	] );

	// Ховаємо стандартний блок Shipping address — для НП він не потрібен
	wp_add_inline_style( 'wc-blocks-style', '
		.wp-block-woocommerce-checkout-shipping-address-block { display: none !important; }
	' );
}

// ─── Сумісність з WP 6.9.1: jQuery може не бути зареєстрованим ──────────────
// У WP 6.9.1 змінився порядок реєстрації дефолтних скриптів.
// Якщо WooCommerce вже намагається зареєструвати свої скрипти до того,
// як jQuery зареєстровано — додаємо його вручну на найранньому хуку.
add_action( 'wp_default_scripts', static function ( WP_Scripts $scripts ): void {
	if ( ! isset( $scripts->registered['jquery'] ) ) {
		$scripts->add( 'jquery', false, [ 'jquery-core' ], '3.7.1' );
	}
	if ( ! isset( $scripts->registered['jquery-core'] ) ) {
		$scripts->add(
			'jquery-core',
			'/wp-includes/js/jquery/jquery.min.js',
			[],
			'3.7.1'
		);
	}
}, 1 );

// ─── HPOS-сумісність ──────────────────────────────────────────────────────────
add_action( 'before_woocommerce_init', static function (): void {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			NP_SHIPPING_FILE,
			true
		);
	}
} );
