<?php
/**
 * User reward points list table.
 *
 * @package UltimatePointsRewards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Displays point balances grouped by user.
 */
class ASP_UPR_User_Points_List_Table extends \WP_List_Table {
	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'asp_upr_user_points',
				'plural'   => 'asp_upr_user_points',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Prepare table items.
	 *
	 * @return void
	 */
	public function prepare_items() {
		global $wpdb;

		$per_page     = $this->get_items_per_page( 'asp_upr_user_points_per_page', 20 );
		$current_page = $this->get_pagenum();
		$offset       = ( $current_page - 1 ) * $per_page;
		$ledger       = ASP_UPR_Schema::ledger_table();
		$users        = $wpdb->users;
		$search       = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		$user_args    = array();
		$user_where   = '';

		if ( '' !== $search ) {
			$like        = '%' . $wpdb->esc_like( $search ) . '%';
			$user_where  = 'WHERE user_login LIKE %s OR user_email LIKE %s OR display_name LIKE %s OR CAST(ID AS CHAR) LIKE %s';
			$user_args[] = $like;
			$user_args[] = $like;
			$user_args[] = $like;
			$user_args[] = $like;
		}

		$user_sql = "SELECT ID FROM {$users} {$user_where}";
		$user_ids = $user_args ? $wpdb->get_col( $wpdb->prepare( $user_sql, $user_args ) ) : $wpdb->get_col( $user_sql );
		$user_ids = array_map( 'absint', (array) $user_ids );

		$ledger_ids = $wpdb->get_col( "SELECT DISTINCT user_id FROM {$ledger}" );
		$ledger_ids = array_map( 'absint', (array) $ledger_ids );

		if ( '' !== $search ) {
			$ledger_ids = array_values(
				array_filter(
					$ledger_ids,
					static function ( $user_id ) use ( $search ) {
						if ( false !== stripos( (string) $user_id, $search ) ) {
							return true;
						}

						return 0 === $user_id && false !== stripos( 'guest unknown user', $search );
					}
				)
			);
		}

		$all_user_ids = array_values( array_unique( array_merge( $user_ids, $ledger_ids ) ) );
		$stats        = $this->get_points_stats_for_users( $all_user_ids, $ledger );
		$user_rows    = $this->get_users_for_points_log( $all_user_ids, $users );
		$items        = array();

		foreach ( $all_user_ids as $user_id ) {
			$user = isset( $user_rows[ $user_id ] ) ? $user_rows[ $user_id ] : array();
			$row  = isset( $stats[ $user_id ] ) ? $stats[ $user_id ] : array();

			$items[] = array(
				'user_id'           => $user_id,
				'user_login'        => isset( $user['user_login'] ) ? $user['user_login'] : '',
				'user_email'        => isset( $user['user_email'] ) ? $user['user_email'] : '',
				'display_name'      => isset( $user['display_name'] ) ? $user['display_name'] : '',
				'balance'           => isset( $row['balance'] ) ? (float) $row['balance'] : 0,
				'total_earned'      => isset( $row['total_earned'] ) ? (float) $row['total_earned'] : 0,
				'total_spent'       => isset( $row['total_spent'] ) ? (float) $row['total_spent'] : 0,
				'transaction_count' => isset( $row['transaction_count'] ) ? absint( $row['transaction_count'] ) : 0,
				'last_activity'     => isset( $row['last_activity'] ) ? $row['last_activity'] : '',
			);
		}

		usort( $items, array( $this, 'sort_points_log_items' ) );

		$total                 = count( $items );
		$this->items           = array_slice( $items, $offset, $per_page );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'user' );

		$this->process_bulk_action();
		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total / $per_page ),
			)
		);
	}

	/**
	 * Get aggregate point stats for user IDs.
	 *
	 * @param array  $user_ids User IDs.
	 * @param string $ledger Ledger table name.
	 * @return array<int,array<string,mixed>>
	 */
	private function get_points_stats_for_users( $user_ids, $ledger ) {
		global $wpdb;

		if ( empty( $user_ids ) ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $user_ids ), '%d' ) );
		$sql          = "SELECT user_id,
				COALESCE(SUM(CASE WHEN status = 'approved' THEN points ELSE 0 END), 0) AS balance,
				COALESCE(SUM(CASE WHEN points > 0 THEN points ELSE 0 END), 0) AS total_earned,
				ABS(COALESCE(SUM(CASE WHEN points < 0 THEN points ELSE 0 END), 0)) AS total_spent,
				COUNT(id) AS transaction_count,
				MAX(created_at) AS last_activity
			FROM {$ledger}
			WHERE user_id IN ({$placeholders})
			GROUP BY user_id";
		$rows         = $wpdb->get_results( $wpdb->prepare( $sql, $user_ids ), ARRAY_A );
		$stats        = array();

		foreach ( (array) $rows as $row ) {
			$stats[ absint( $row['user_id'] ) ] = $row;
		}

		return $stats;
	}

	/**
	 * Get WordPress user details for points log rows.
	 *
	 * @param array  $user_ids User IDs.
	 * @param string $users Users table name.
	 * @return array<int,array<string,string>>
	 */
	private function get_users_for_points_log( $user_ids, $users ) {
		global $wpdb;

		$user_ids = array_values( array_filter( array_map( 'absint', $user_ids ) ) );
		if ( empty( $user_ids ) ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $user_ids ), '%d' ) );
		$rows         = $wpdb->get_results( $wpdb->prepare( "SELECT ID, user_login, user_email, display_name FROM {$users} WHERE ID IN ({$placeholders})", $user_ids ), ARRAY_A );
		$users_by_id  = array();

		foreach ( (array) $rows as $row ) {
			$users_by_id[ absint( $row['ID'] ) ] = $row;
		}

		return $users_by_id;
	}

	/**
	 * Sort point log rows.
	 *
	 * @param array $a First row.
	 * @param array $b Second row.
	 * @return int
	 */
	private function sort_points_log_items( $a, $b ) {
		$balance_compare = (float) $b['balance'] <=> (float) $a['balance'];
		if ( 0 !== $balance_compare ) {
			return $balance_compare;
		}

		$activity_compare = strcmp( (string) $b['last_activity'], (string) $a['last_activity'] );
		if ( 0 !== $activity_compare ) {
			return $activity_compare;
		}

		return absint( $b['user_id'] ) <=> absint( $a['user_id'] );
	}

	/**
	 * Get columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'                => '<input type="checkbox" />',
			'user'              => __( 'User', 'asp-upr-ultimate-points-and-rewards-program' ),
			'balance'           => __( 'Balance', 'asp-upr-ultimate-points-and-rewards-program' ),
			'total_earned'      => __( 'Total Earned', 'asp-upr-ultimate-points-and-rewards-program' ),
			'total_spent'       => __( 'Total Redeemed/Deducted', 'asp-upr-ultimate-points-and-rewards-program' ),
			'transaction_count' => __( 'Transactions', 'asp-upr-ultimate-points-and-rewards-program' ),
			'last_activity'     => __( 'Last Activity', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
	}

	/**
	 * Get bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array(
			'delete_points' => __( 'Delete Points', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
	}

	/**
	 * Render checkbox column.
	 *
	 * @param array $item Row item.
	 * @return string
	 */
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="user_ids[]" value="%d" />', absint( $item['user_id'] ) );
	}

	/**
	 * Extra controls above the table.
	 *
	 * @param string $which Table position.
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		?>
		<div class="alignleft actions">
			<button type="button" class="button" id="asp-upr-manual-points-open"><?php esc_html_e( 'Manually Add/Remove Points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render user column.
	 *
	 * @param array $item Row item.
	 * @return string
	 */
	public function column_user( $item ) {
		$user_id = absint( $item['user_id'] );
		$name    = ! empty( $item['display_name'] ) ? $item['display_name'] : $item['user_login'];
		$email   = ! empty( $item['user_email'] ) ? $item['user_email'] : '-';
		$url     = $user_id ? get_edit_user_link( $user_id ) : '';

		if ( ! $name ) {
			$name = 0 === $user_id ? __( 'Guest / Unknown user', 'asp-upr-ultimate-points-and-rewards-program' ) : sprintf( __( 'User #%d', 'asp-upr-ultimate-points-and-rewards-program' ), $user_id );
		}

		if ( ! $url ) {
			return sprintf( '<strong>%1$s</strong><br><span class="description">%2$s<br>#%3$d</span>', esc_html( $name ), esc_html( $email ), $user_id );
		}

		return sprintf(
			'<a href="%1$s"><strong>%2$s</strong></a><br><span class="description">%3$s<br>#%4$d</span>',
			esc_url( $url ),
			esc_html( $name ),
			esc_html( $email ),
			$user_id
		);
	}

	/**
	 * Render default columns.
	 *
	 * @param array  $item Row item.
	 * @param string $column_name Column name.
	 * @return string
	 */
	public function column_default( $item, $column_name ) {
		if ( in_array( $column_name, array( 'balance', 'total_earned', 'total_spent' ), true ) ) {
			return 0.0 === (float) $item[ $column_name ] ? '0' : esc_html( wc_format_decimal( $item[ $column_name ] ) );
		}

		if ( 'last_activity' === $column_name ) {
			return $item['last_activity'] ? esc_html( wc_format_datetime( wc_string_to_datetime( $item['last_activity'] ) ) ) : esc_html__( 'Never', 'asp-upr-ultimate-points-and-rewards-program' );
		}

		return isset( $item[ $column_name ] ) ? esc_html( $item[ $column_name ] ) : '';
	}

	/**
	 * Message for empty table.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No user reward point records found.', 'asp-upr-ultimate-points-and-rewards-program' );
	}
}