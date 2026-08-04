<?php

defined( 'ABSPATH' ) || exit;

class NP_Webhook {

	private const NAMESPACE = 'nova-poshta/v1';
	private const ROUTE     = '/webhook';

	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	// ─── Реєстрація ендпоінтів ────────────────────────────────────────────────

	public function register_routes(): void {
		register_rest_route( self::NAMESPACE, self::ROUTE, [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ $this, 'handle_webhook' ],
			'permission_callback' => [ $this, 'verify_webhook_signature' ],
			'args'                => $this->get_webhook_args(),
		] );

		// Ендпоінт для AJAX-пошуку міст (для checkout)
		register_rest_route( self::NAMESPACE, '/cities', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'search_cities' ],
			'permission_callback' => '__return_true',
			'args'                => [
				'query' => [
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
					'validate_callback' => static fn( $v ) => strlen( $v ) >= 2,
				],
				'api_key' => [
					'required'          => false,
					'sanitize_callback' => 'sanitize_text_field',
				],
			],
		] );

		// Ендпоінт для AJAX-пошуку відділень
		register_rest_route( self::NAMESPACE, '/warehouses', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [ $this, 'search_warehouses' ],
			'permission_callback' => '__return_true',
			'args'                => [
				'city_ref' => [
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				],
				'query' => [
					'required'          => false,
					'sanitize_callback' => 'sanitize_text_field',
				],
			],
		] );
	}

	// ─── Верифікація підпису ──────────────────────────────────────────────────

	/**
	 * Перевіряємо підпис webhook-запиту.
	 *
	 * НП передає X-NP-Signature: HMAC-SHA256(body, secret).
	 *
	 * @param WP_REST_Request $request Запит.
	 * @return bool|WP_Error
	 */
	public function verify_webhook_signature( WP_REST_Request $request ) {
		$secret = get_option( 'np_webhook_secret', '' );

		// Якщо секрет не налаштований — дозволяємо для зворотної сумісності (з попередженням)
		if ( empty( $secret ) ) {
			NP_Logger::warning( 'Webhook secret is not set. Accepting request without verification.' );
			return true;
		}

		$signature = $request->get_header( 'X-NP-Signature' );
		if ( empty( $signature ) ) {
			NP_Logger::error( 'Webhook: missing signature header.' );
			return new WP_Error(
				'np_missing_signature',
				__( 'Відсутній заголовок підпису.', 'nova-poshta-shipping' ),
				[ 'status' => 401 ]
			);
		}

		$expected = hash_hmac( 'sha256', $request->get_body(), $secret );

		if ( ! hash_equals( $expected, $signature ) ) {
			NP_Logger::error( 'Webhook: invalid signature.', [
				'received' => $signature,
				'expected' => substr( $expected, 0, 8 ) . '…',
			] );
			return new WP_Error(
				'np_invalid_signature',
				__( 'Невірний підпис запиту.', 'nova-poshta-shipping' ),
				[ 'status' => 403 ]
			);
		}

		return true;
	}

	// ─── Обробка webhook ──────────────────────────────────────────────────────

	/**
	 * Обробляємо вхідний webhook від НП.
	 *
	 * @param WP_REST_Request $request Запит.
	 * @return WP_REST_Response
	 */
	public function handle_webhook( WP_REST_Request $request ): WP_REST_Response {
		$data = $request->get_json_params();

		NP_Logger::info( 'Webhook received.', [ 'payload' => $data ] );

		$ttn    = sanitize_text_field( $data['ttn']    ?? '' );
		$status = sanitize_text_field( $data['status'] ?? '' );

		if ( empty( $ttn ) || empty( $status ) ) {
			NP_Logger::warning( 'Webhook: missing ttn or status.', $data );
			return new WP_REST_Response( [ 'success' => false, 'message' => 'Missing fields' ], 422 );
		}

		$order = $this->find_order_by_ttn( $ttn );

		if ( ! $order ) {
			NP_Logger::warning( "Webhook: order not found for TTN {$ttn}." );
			// Повертаємо 200, щоб НП не повторював запит
			return new WP_REST_Response( [ 'success' => true, 'message' => 'Order not found, ignored' ], 200 );
		}

		$wc_status = $this->map_np_status_to_wc( $status );

		if ( $wc_status ) {
			$order->update_status( $wc_status, sprintf(
				/* translators: %s: NP status */
				__( 'Статус Нова Пошта: %s', 'nova-poshta-shipping' ),
				$status
			) );
		}

		$order->update_meta_data( '_np_last_status', $status );
		$order->update_meta_data( '_np_last_status_time', current_time( 'mysql', true ) );
		$order->save();

		NP_Logger::info( "Webhook: order #{$order->get_id()} updated.", [
			'ttn'    => $ttn,
			'status' => $status,
			'wc'     => $wc_status,
		] );

		/**
		 * Дозволяє стороннім плагінам реагувати на webhook НП.
		 *
		 * @param WC_Order $order   Замовлення.
		 * @param string   $ttn     Номер ТТН.
		 * @param string   $status  Статус від НП.
		 */
		do_action( 'np_shipping_webhook_received', $order, $ttn, $status );

		return new WP_REST_Response( [ 'success' => true ], 200 );
	}

	// ─── AJAX-ендпоінти ───────────────────────────────────────────────────────

	public function search_cities( WP_REST_Request $request ): WP_REST_Response {
		$api_key = $request->get_param( 'api_key' ) ?: get_option( 'np_api_key', '' );
		$api     = new NP_API( $api_key );
		$result  = $api->get_cities( $request->get_param( 'query' ) );

		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( [ 'error' => $result->get_error_message() ], 500 );
		}

		return new WP_REST_Response( $result, 200 );
	}

	public function search_warehouses( WP_REST_Request $request ): WP_REST_Response {
		$api    = new NP_API( get_option( 'np_api_key', '' ) );
		$result = $api->get_warehouses(
			$request->get_param( 'city_ref' ),
			$request->get_param( 'query' ) ?? ''
		);

		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( [ 'error' => $result->get_error_message() ], 500 );
		}

		return new WP_REST_Response( $result, 200 );
	}

	// ─── Допоміжні методи ────────────────────────────────────────────────────

	/**
	 * Знайти замовлення за ТТН.
	 *
	 * @param string $ttn Номер ТТН.
	 * @return WC_Order|null
	 */
	private function find_order_by_ttn( string $ttn ): ?WC_Order {
		$orders = wc_get_orders( [
			'meta_key'   => '_np_ttn',
			'meta_value' => $ttn,
			'limit'      => 1,
		] );

		return $orders[0] ?? null;
	}

	/**
	 * Зіставити статус НП зі статусом WooCommerce.
	 *
	 * @param string $np_status Статус від НП.
	 * @return string|null WC-статус або null якщо зіставлення відсутнє.
	 */
	private function map_np_status_to_wc( string $np_status ): ?string {
		$map = [
			'Delivered'       => 'completed',
			'Arrived'         => 'on-hold',
			'InCity'          => 'processing',
			'WaitingForPick'  => 'on-hold',
			'Returned'        => 'refunded',
			'Lost'            => 'failed',
			'NotDelivered'    => 'failed',
		];

		/**
		 * Дозволяє перевизначити зіставлення статусів.
		 *
		 * @param array  $map       Масив зіставлення.
		 * @param string $np_status Поточний статус НП.
		 */
		$map = apply_filters( 'np_shipping_status_map', $map, $np_status );

		return $map[ $np_status ] ?? null;
	}

	/**
	 * Визначаємо дозволені поля webhook-запиту.
	 *
	 * @return array
	 */
	private function get_webhook_args(): array {
		return [
			'ttn' => [
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => static fn( $v ) => ! empty( $v ) && strlen( $v ) <= 14,
				'description'       => __( 'Номер ТТН', 'nova-poshta-shipping' ),
			],
			'status' => [
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
				'description'       => __( 'Статус посилки', 'nova-poshta-shipping' ),
			],
		];
	}
}

