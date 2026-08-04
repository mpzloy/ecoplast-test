<?php

defined( 'ABSPATH' ) || exit;

class NP_API {

	private const API_URL     = 'https://api.novaposhta.ua/v2.0/json/';
	private const TIMEOUT     = 15;
	private const CACHE_GROUP = 'np_shipping';

	/** @var string Nova Poshta API key */
	private string $api_key;

	public function __construct( string $api_key ) {
		$this->api_key = $api_key;
	}

	// ─── Публічні методи ──────────────────────────────────────────────────────

	/**
	 * Розрахунок вартості доставки.
	 *
	 * @param array $params Параметри запиту.
	 * @return array|WP_Error
	 */
	public function calculate_shipping_cost( array $params ) {
		$result = $this->request( 'InternetDocument', 'getDocumentPrice', $params );
		// getDocumentPrice повертає масив з одним елементом — беремо перший
		return is_wp_error( $result ) ? $result : ( $result[0] ?? $result );
	}

	/**
	 * Отримати список міст (із кешуванням).
	 *
	 * @param string $query Рядок пошуку.
	 * @return array|WP_Error
	 */
	public function get_cities( string $query = '' ) {
		$cache_key = 'cities_' . md5( $query );
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return $cached;
		}

		$result = $this->request( 'Address', 'getCities', [
			'FindByString' => sanitize_text_field( $query ),
			'Limit'        => 20,
		] );

		if ( ! is_wp_error( $result ) ) {
			wp_cache_set( $cache_key, $result, self::CACHE_GROUP, HOUR_IN_SECONDS );
		}

		return $result;
	}

	/**
	 * Отримати список відділень у місті.
	 *
	 * @param string $city_ref Ref міста.
	 * @return array|WP_Error
	 */
	public function get_warehouses( string $city_ref, string $query = '' ) {
		$params = [
			'CityRef' => sanitize_text_field( $city_ref ),
			'Limit'   => 50,
		];

		if ( $query !== '' ) {
			$params['FindByString'] = sanitize_text_field( $query );
		}

		return $this->request( 'AddressGeneral', 'getWarehouses', $params );
	}

	/**
	 * Відстежити посилку за ТТН.
	 *
	 * @param string $ttn Номер ТТН.
	 * @return array|WP_Error
	 */
	public function track_parcel( string $ttn ) {
		return $this->request( 'TrackingDocument', 'getStatusDocuments', [
			'Documents' => [ [ 'DocumentNumber' => sanitize_text_field( $ttn ) ] ],
		] );
	}

	// ─── Приватні методи ──────────────────────────────────────────────────────

	/**
	 * Виконати HTTP-запит до API.
	 *
	 * @param string $model      Модель API.
	 * @param string $method     Метод API.
	 * @param array  $properties Параметри запиту.
	 * @return array|WP_Error    Повний масив data[]
	 */
	private function request( string $model, string $method, array $properties = [] ) {
		if ( empty( $this->api_key ) ) {
			NP_Logger::error( 'API key is not configured.' );
			return new WP_Error( 'np_no_api_key', __( 'API-ключ Нової Пошти не налаштований.', 'nova-poshta-shipping' ) );
		}

		$body = wp_json_encode( [
			'apiKey'           => $this->api_key,
			'modelName'        => $model,
			'calledMethod'     => $method,
			'methodProperties' => $properties,
		] );

		NP_Logger::debug( "API request: {$model}/{$method}", [ 'properties' => $properties ] );

		$response = wp_remote_post( self::API_URL, [
			'timeout'     => self::TIMEOUT,
			'headers'     => [
				'Content-Type' => 'application/json; charset=utf-8',
				'Accept'       => 'application/json',
			],
			'body'        => $body,
			'data_format' => 'body',
		] );

		return $this->parse_response( $response, "{$model}/{$method}" );
	}

	/**
	 * Парсинг відповіді API.
	 *
	 * @param array|WP_Error $response Відповідь wp_remote_post.
	 * @param string         $context  Контекст для логу.
	 * @return array|WP_Error          Повний масив data[]
	 */
	private function parse_response( $response, string $context ) {
		if ( is_wp_error( $response ) ) {
			NP_Logger::error( "HTTP error [{$context}]", [ 'message' => $response->get_error_message() ] );
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( 200 !== (int) $code ) {
			NP_Logger::error( "Non-200 response [{$context}]", [ 'code' => $code ] );
			return new WP_Error( 'np_api_error', sprintf(
				/* translators: %d: HTTP status code */
				__( 'API повернув статус %d.', 'nova-poshta-shipping' ),
				$code
			) );
		}

		$data = json_decode( $body, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			NP_Logger::error( "JSON parse error [{$context}]" );
			return new WP_Error( 'np_json_error', __( 'Некоректна відповідь від API Нова Пошта.', 'nova-poshta-shipping' ) );
		}

		if ( empty( $data['success'] ) ) {
			$errors = $data['errors'] ?? [];
			$msg    = is_array( $errors ) ? implode( '; ', $errors ) : (string) $errors;
			NP_Logger::warning( "API returned errors [{$context}]", [ 'errors' => $errors ] );
			return new WP_Error( 'np_api_response_error', $msg );
		}

		NP_Logger::debug( "API success [{$context}]" );

		// Завжди повертаємо повний масив data — caller сам обере потрібний елемент
		return $data['data'] ?? [];
	}
}
