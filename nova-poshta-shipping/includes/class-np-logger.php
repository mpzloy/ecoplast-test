<?php

defined( 'ABSPATH' ) || exit;

class NP_Logger {

	public const LEVEL_DEBUG   = 'debug';
	public const LEVEL_INFO    = 'info';
	public const LEVEL_WARNING = 'warning';
	public const LEVEL_ERROR   = 'error';

	/** Назва таблиці без префіксу */
	private const TABLE = 'np_shipping_logs';

	/** Скільки днів зберігати логи */
	private const RETENTION_DAYS = 30;

	// ─── Публічний інтерфейс ──────────────────────────────────────────────────

	public static function debug( string $message, array $context = [] ): void {
		// Debug-логи пишемо лише якщо увімкнено WP_DEBUG
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			self::log( self::LEVEL_DEBUG, $message, $context );
		}
	}

	public static function info( string $message, array $context = [] ): void {
		self::log( self::LEVEL_INFO, $message, $context );
	}

	public static function warning( string $message, array $context = [] ): void {
		self::log( self::LEVEL_WARNING, $message, $context );
	}

	public static function error( string $message, array $context = [] ): void {
		self::log( self::LEVEL_ERROR, $message, $context );
	}

	// ─── Читання логів (для адмін-сторінки) ──────────────────────────────────

	/**
	 * Отримати записи логів із пагінацією.
	 *
	 * @param int    $per_page Кількість записів на сторінку.
	 * @param int    $page     Номер сторінки (починаючи з 1).
	 * @param string $level    Фільтр за рівнем (або '' для всіх).
	 * @return array{ items: array, total: int }
	 */
	public static function get_logs( int $per_page = 50, int $page = 1, string $level = '' ): array {
		global $wpdb;

		$table  = $wpdb->prefix . self::TABLE;
		$offset = ( $page - 1 ) * $per_page;

		$where = '';
		$args  = [];
		if ( $level ) {
			$where  = 'WHERE level = %s';
			$args[] = sanitize_key( $level );
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d",
				...array_merge( $args, [ $per_page, $offset ] )
			),
			ARRAY_A
		);

		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} {$where}",
				...$args
			)
		);
		// phpcs:enable

		return compact( 'items', 'total' );
	}

	/**
	 * Видалити всі записи з таблиці.
	 */
	public static function clear_all(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( 'TRUNCATE TABLE ' . $wpdb->prefix . self::TABLE );
	}

	// ─── Обслуговування ───────────────────────────────────────────────────────

	/**
	 * Створити таблицю логів при активації плагіну.
	 */
	public static function create_table(): void {
		global $wpdb;

		$table      = $wpdb->prefix . self::TABLE;
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS {$table} (
			id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			level       VARCHAR(10)  NOT NULL DEFAULT 'info',
			message     TEXT         NOT NULL,
			context     LONGTEXT     DEFAULT NULL,
			created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY level (level),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Видалити старі логи (викликається за розкладом).
	 */
	public static function cleanup_old_logs(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM ' . $wpdb->prefix . self::TABLE . ' WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)',
				self::RETENTION_DAYS
			)
		);
	}

	// ─── Приватні методи ──────────────────────────────────────────────────────

	private static function log( string $level, string $message, array $context ): void {
		global $wpdb;

		// WC-логер (якщо доступний)
		if ( function_exists( 'wc_get_logger' ) ) {
			$wc_logger = wc_get_logger();
			$wc_logger->log( $level, $message, [ 'source' => 'nova-poshta-shipping' ] );
		}

		// Таблиця БД
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . self::TABLE,
			[
				'level'      => $level,
				'message'    => $message,
				'context'    => $context ? wp_json_encode( $context, JSON_UNESCAPED_UNICODE ) : null,
				'created_at' => current_time( 'mysql', true ),
			],
			[ '%s', '%s', '%s', '%s' ]
		);
	}
}

