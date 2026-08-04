<?php

defined( 'ABSPATH' ) || exit;

class NP_Shipping_Method extends WC_Shipping_Method {

	public $id = 'nova_poshta_shipping';

	/** @var NP_API */
	private NP_API $api;

	public function __construct( int $instance_id = 0 ) {
		parent::__construct( $instance_id );

		$this->method_title       = __( 'Нова Пошта', 'nova-poshta-shipping' );
		$this->method_description = __( 'Доставка через Нова Пошта: до відділення або кур\'єром.', 'nova-poshta-shipping' );
		$this->supports           = [ 'shipping-zones', 'instance-settings', 'settings' ];
		$this->title              = $this->get_option( 'title', __( 'Нова Пошта', 'nova-poshta-shipping' ) );

		$this->init();

		$this->api = new NP_API( get_option( 'np_api_key', '' ) );
	}

	// ─── Ініціалізація налаштувань ────────────────────────────────────────────

	public function init(): void {
		$this->init_form_fields();
		$this->init_settings();

		add_action( 'woocommerce_update_options_shipping_' . $this->id, [ $this, 'process_admin_options' ] );
	}

	public function init_form_fields(): void {
		$this->form_fields = [
			'enabled' => [
				'title'   => __( 'Увімкнути', 'nova-poshta-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Увімкнути метод доставки', 'nova-poshta-shipping' ),
				'default' => 'yes',
			],
			'title'   => [
				'title'       => __( 'Назва методу', 'nova-poshta-shipping' ),
				'type'        => 'text',
				'description' => __( 'Буде показана покупцю на сторінці оформлення замовлення.', 'nova-poshta-shipping' ),
				'default'     => __( 'Нова Пошта', 'nova-poshta-shipping' ),
				'desc_tip'    => true,
			],
			'delivery_type' => [
				'title'   => __( 'Тип доставки', 'nova-poshta-shipping' ),
				'type'    => 'select',
				'options' => [
					'WarehouseWarehouse' => __( 'Відділення → Відділення', 'nova-poshta-shipping' ),
					'WarehouseDoors'     => __( 'Відділення → Адреса', 'nova-poshta-shipping' ),
					'DoorsWarehouse'     => __( 'Адреса → Відділення', 'nova-poshta-shipping' ),
					'DoorsDoors'         => __( 'Адреса → Адреса', 'nova-poshta-shipping' ),
				],
				'default' => 'WarehouseWarehouse',
			],
			'free_shipping_threshold' => [
				'title'       => __( 'Безкоштовна доставка від (₴)', 'nova-poshta-shipping' ),
				'type'        => 'price',
				'description' => __( 'Залиште 0 щоб не застосовувати.', 'nova-poshta-shipping' ),
				'default'     => '0',
				'desc_tip'    => true,
			],
			'fallback_cost' => [
				'title'       => __( 'Резервна вартість (₴)', 'nova-poshta-shipping' ),
				'type'        => 'price',
				'description' => __( 'Застосовується якщо API недоступний.', 'nova-poshta-shipping' ),
				'default'     => '80',
				'desc_tip'    => true,
			],
		];
	}

	// ─── Розрахунок тарифів ───────────────────────────────────────────────────

	/**
	 * Головний метод — викликається WooCommerce для розрахунку ставок.
	 *
	 * @param array $package Пакет із товарами та адресою.
	 */
	public function calculate_shipping( $package = [] ): void {
		if ( 'yes' !== $this->get_option( 'enabled' ) ) {
			return;
		}

		// Безкоштовна доставка
		$threshold = (float) $this->get_option( 'free_shipping_threshold', 0 );
		if ( $threshold > 0 && $package['cart_subtotal'] >= $threshold ) {
			$this->add_rate( [
				'id'    => $this->id . '_free',
				'label' => sprintf(
					/* translators: %s: method title */
					__( '%s (безкоштовно)', 'nova-poshta-shipping' ),
					$this->title
				),
				'cost'  => 0,
			] );
			return;
		}

		$cost = $this->fetch_rate( $package );

		$this->add_rate( [
			'id'        => $this->id,
			'label'     => $this->title,
			'cost'      => $cost,
			'meta_data' => [ 'np_delivery_type' => $this->get_option( 'delivery_type' ) ],
		] );
	}

	/**
	 * Отримуємо вартість доставки з API.
	 *
	 * @param array $package WooCommerce-пакет.
	 * @return float
	 */
	private function fetch_rate( array $package ): float {
		$city_recipient = sanitize_text_field( $package['destination']['city'] ?? '' );
		$weight         = $this->calculate_package_weight( $package );
		$delivery_type  = sanitize_text_field( $this->get_option( 'delivery_type', 'WarehouseWarehouse' ) );
		$cost_of_goods  = (float) $package['cart_subtotal'];

		$result = $this->api->calculate_shipping_cost( [
			'CitySender'          => get_option( 'np_city_sender_ref', '' ),
			'CityRecipient'       => $city_recipient,
			'Weight'              => $weight,
			'ServiceType'         => $delivery_type,
			'Cost'                => $cost_of_goods,
			'CargoType'           => 'Cargo',
			'SeatsAmount'         => 1,
		] );

		if ( is_wp_error( $result ) || empty( $result['Cost'] ) ) {
			NP_Logger::warning( 'API rate fetch failed, using fallback.', [
				'error'   => is_wp_error( $result ) ? $result->get_error_message() : 'empty response',
				'package' => $city_recipient,
			] );
			return (float) $this->get_option( 'fallback_cost', 80 );
		}

		NP_Logger::info( 'Rate fetched successfully.', [
			'city'   => $city_recipient,
			'weight' => $weight,
			'cost'   => $result['Cost'],
		] );

		return (float) $result['Cost'];
	}

	/**
	 * Рахуємо загальну вагу пакету (кг).
	 *
	 * @param array $package WooCommerce-пакет.
	 * @return float
	 */
	private function calculate_package_weight( array $package ): float {
		$total = 0.0;
		foreach ( $package['contents'] as $item ) {
			$product = $item['data'];
			$weight  = $product->get_weight() ?: 0.5; // дефолт 500г
			$total  += $weight * $item['quantity'];
		}
		return max( $total, 0.1 );
	}

	// ─── Checkout: поля для відділення ────────────────────────────────────────

	/**
	 * Додаємо поле "Відділення Нової Пошти" на сторінку checkout.
	 */
	public static function add_checkout_fields(): void {
		// Визначаємо чи НП вже вибрана (для початкового стану)
		$chosen    = WC()->session ? WC()->session->get( 'chosen_shipping_methods', [] ) : [];
		$np_active = ! empty( $chosen ) && strpos( $chosen[0] ?? '', 'nova_poshta_shipping' ) !== false;
		$display   = $np_active ? '' : 'display:none;';
		?>
		<div id="np-warehouse-field" class="np-checkout-section" style="<?php echo esc_attr( $display ); ?>">
			<h3><?php esc_html_e( 'Доставка Нова Пошта', 'nova-poshta-shipping' ); ?></h3>
			<?php
			woocommerce_form_field( 'np_city', [
				'type'              => 'text',
				'label'             => __( 'Місто', 'nova-poshta-shipping' ),
				'placeholder'       => __( 'Введіть назву міста', 'nova-poshta-shipping' ),
				'required'          => false,
				'class'             => [ 'form-row-first' ],
				'custom_attributes' => [ 'list' => 'np-cities-datalist', 'autocomplete' => 'off' ],
			], WC()->checkout->get_value( 'np_city' ) );
			?>
			<datalist id="np-cities-datalist"></datalist>
			<input type="hidden" id="np_city_ref" name="np_city_ref" value="" />
			<?php
			woocommerce_form_field( 'np_warehouse', [
				'type'              => 'text',
				'label'             => __( 'Відділення / Поштомат', 'nova-poshta-shipping' ),
				'placeholder'       => __( 'Оберіть місто, потім відділення', 'nova-poshta-shipping' ),
				'required'          => false,
				'class'             => [ 'form-row-last' ],
				'custom_attributes' => [ 'list' => 'np-warehouses-datalist', 'autocomplete' => 'off' ],
			], WC()->checkout->get_value( 'np_warehouse' ) );
			?>
			<datalist id="np-warehouses-datalist"></datalist>
		</div>
		<?php
	}

	// ─── Валідація checkout ───────────────────────────────────────────────────

	/**
	 * Валідуємо поля Нової Пошти при оформленні замовлення.
	 */
	public static function validate_checkout_fields(): void {
		$chosen = WC()->session ? WC()->session->get( 'chosen_shipping_methods', [] ) : [];
		if ( empty( $chosen ) || strpos( $chosen[0] ?? '', 'nova_poshta_shipping' ) === false ) {
			return;
		}

		$city      = isset( $_POST['np_city'] ) ? sanitize_text_field( wp_unslash( $_POST['np_city'] ) ) : '';
		$warehouse = isset( $_POST['np_warehouse'] ) ? sanitize_text_field( wp_unslash( $_POST['np_warehouse'] ) ) : '';

		if ( empty( $city ) ) {
			wc_add_notice(
				__( 'Будь ласка, вкажіть місто для доставки Нова Пошта.', 'nova-poshta-shipping' ),
				'error'
			);
		}

		if ( empty( $warehouse ) ) {
			wc_add_notice(
				__( 'Будь ласка, вкажіть відділення Нова Пошта.', 'nova-poshta-shipping' ),
				'error'
			);
		}
	}

	// ─── Збереження даних у замовленні ───────────────────────────────────────

	/**
	 * Зберігаємо дані Нової Пошти в замовленні.
	 *
	 * @param int $order_id ID замовлення.
	 */
	public static function save_order_meta( int $order_id ): void {
		$chosen = WC()->session ? WC()->session->get( 'chosen_shipping_methods', [] ) : [];
		if ( empty( $chosen ) || strpos( $chosen[0] ?? '', 'nova_poshta_shipping' ) === false ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		if ( isset( $_POST['np_city'] ) ) {
			$order->update_meta_data( '_np_city', sanitize_text_field( wp_unslash( $_POST['np_city'] ) ) );
		}
		if ( isset( $_POST['np_warehouse'] ) ) {
			$order->update_meta_data( '_np_warehouse', sanitize_text_field( wp_unslash( $_POST['np_warehouse'] ) ) );
		}

		$order->update_meta_data( '_np_delivery_type', sanitize_key( get_option( 'np_delivery_type', 'WarehouseWarehouse' ) ) );
		$order->save();

		NP_Logger::info( 'Order meta saved.', [
			'order_id'  => $order_id,
			'city'      => $order->get_meta( '_np_city' ),
			'warehouse' => $order->get_meta( '_np_warehouse' ),
		] );
	}

	// ─── Відображення в адмін-панелі ─────────────────────────────────────────

	/**
	 * Показуємо дані НП у деталях замовлення (адмін).
	 *
	 * @param WC_Order $order Замовлення.
	 */
	public static function display_order_meta( WC_Order $order ): void {
		$city      = $order->get_meta( '_np_city' );
		$warehouse = $order->get_meta( '_np_warehouse' );
		$ttn       = $order->get_meta( '_np_ttn' );

		if ( ! $city && ! $warehouse ) {
			return;
		}
		?>
		<div class="np-order-meta">
			<h4><?php esc_html_e( 'Нова Пошта', 'nova-poshta-shipping' ); ?></h4>
			<p>
				<strong><?php esc_html_e( 'Місто:', 'nova-poshta-shipping' ); ?></strong>
				<?php echo esc_html( $city ); ?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Відділення:', 'nova-poshta-shipping' ); ?></strong>
				<?php echo esc_html( $warehouse ); ?>
			</p>
			<?php if ( $ttn ) : ?>
			<p>
				<strong><?php esc_html_e( 'ТТН:', 'nova-poshta-shipping' ); ?></strong>
				<a href="https://novaposhta.ua/tracking/?cargo_number=<?php echo esc_attr( $ttn ); ?>" target="_blank" rel="noopener">
					<?php echo esc_html( $ttn ); ?>
				</a>
			</p>
			<?php endif; ?>
		</div>
		<?php
	}
}

// ─── Хуки checkout (реєструємо після init WooCommerce) ───────────────────────
add_action( 'woocommerce_after_order_notes',        [ 'NP_Shipping_Method', 'add_checkout_fields' ] );
add_action( 'woocommerce_checkout_process',          [ 'NP_Shipping_Method', 'validate_checkout_fields' ] );
add_action( 'woocommerce_checkout_update_order_meta', [ 'NP_Shipping_Method', 'save_order_meta' ] );
add_action( 'woocommerce_admin_order_data_after_shipping_address', [ 'NP_Shipping_Method', 'display_order_meta' ] );

