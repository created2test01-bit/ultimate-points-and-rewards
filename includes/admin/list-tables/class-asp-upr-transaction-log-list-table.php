<?php
/**
 * Reward points transaction log list table.
 *
 * @package UltimatePointsRewards
 */



defined( 'ABSPATH' ) || exit;

/**
 * Displays the master point transaction ledger.
 */
class ASP_UPR_Transaction_Log_List_Table extends \WP_List_Table {
	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'asp_upr_transaction',
				'plural'   => 'asp_upr_transactions',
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

		$per_page     = $this->get_items_per_page( 'asp_upr_transactions_per_page', 20 );
		$current_page = $this->get_pagenum();
		$offset       = ( $current_page - 1 ) * $per_page;
		$ledger       = ASP_UPR_Schema::ledger_table();
		$users        = $wpdb->users;
		$search       = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		$where        = 'WHERE 1=1';
		$args         = array();

		if ( '' !== $search ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= ' AND (u.user_login LIKE %s OR u.user_email LIKE %s OR l.type LIKE %s OR l.description LIKE %s)';
			$args[] = $like;
			$args[] = $like;
			$args[] = $like;
			$args[] = $like;
		}

		$type = isset( $_REQUEST['type'] ) ? sanitize_key( wp_unslash( $_REQUEST['type'] ) ) : '';
		if ( '' !== $type ) {
			$where .= ' AND l.type = %s';
			$args[] = $type;
		}

		$status = isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( $_REQUEST['status'] ) ) : '';
		if ( '' !== $status ) {
			$where .= ' AND l.status = %s';
			$args[] = $status;
		}

		$total_sql = "SELECT COUNT(l.id) FROM {$ledger} l LEFT JOIN {$users} u ON u.ID = l.user_id {$where}";
		$total     = $args ? (int) $wpdb->get_var( $wpdb->prepare( $total_sql, $args ) ) : (int) $wpdb->get_var( $total_sql );

		$query_args   = $args;
		$query_args[] = $per_page;
		$query_args[] = $offset;
		$sql          = "SELECT l.*, u.user_login, u.user_email, u.display_name
			FROM {$ledger} l
			LEFT JOIN {$users} u ON u.ID = l.user_id
			{$where}
			ORDER BY l.created_at DESC, l.id DESC
			LIMIT %d OFFSET %d";

		$this->items = $wpdb->get_results( $wpdb->prepare( $sql, $query_args ), ARRAY_A );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'id' );
		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total / $per_page ),
			)
		);
	}

	/**
	 * Get columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'id'            => __( 'ID', 'asp-upr-ultimate-points-and-rewards-program' ),
			'created_at'    => __( 'Date', 'asp-upr-ultimate-points-and-rewards-program' ),
			'user'          => __( 'User', 'asp-upr-ultimate-points-and-rewards-program' ),
			'type'          => __( 'Type', 'asp-upr-ultimate-points-and-rewards-program' ),
			'points'        => __( 'Points', 'asp-upr-ultimate-points-and-rewards-program' ),
			'balance_after' => __( 'Balance After', 'asp-upr-ultimate-points-and-rewards-program' ),
			'status'        => __( 'Status', 'asp-upr-ultimate-points-and-rewards-program' ),
			'reference_id'  => __( 'Reference', 'asp-upr-ultimate-points-and-rewards-program' ),
			'description'   => __( 'Description', 'asp-upr-ultimate-points-and-rewards-program' ),
			'expires_at'    => __( 'Expires', 'asp-upr-ultimate-points-and-rewards-program' ),
		);
	}

	/**
	 * Extra filters above the table.
	 *
	 * @param string $which Table position.
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$type   = isset( $_REQUEST['type'] ) ? sanitize_key( wp_unslash( $_REQUEST['type'] ) ) : '';
		$status = isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( $_REQUEST['status'] ) ) : '';
		?>
		<div class="alignleft actions">
			<select name="type">
				<option value=""><?php esc_html_e( 'All types', 'asp-upr-ultimate-points-and-rewards-program' ); ?></option>
				<?php foreach ( $this->get_types() as $type_key ) : ?>
					<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( $type, $type_key ); ?>><?php echo esc_html( ucwords( str_replace( '_', ' ', $type_key ) ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="status">
				<option value=""><?php esc_html_e( 'All statuses', 'asp-upr-ultimate-points-and-rewards-program' ); ?></option>
				<?php foreach ( array( 'pending', 'approved', 'expired', 'reversed' ) as $status_key ) : ?>
					<option value="<?php echo esc_attr( $status_key ); ?>" <?php selected( $status, $status_key ); ?>><?php echo esc_html( ucfirst( $status_key ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Filter', 'asp-upr-ultimate-points-and-rewards-program' ), '', 'filter_action', false ); ?>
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
		$name    = $item['display_name'] ? $item['display_name'] : $item['user_login'];
		$url     = get_edit_user_link( $user_id );

		return $url ? sprintf( '<a href="%1$s"><strong>%2$s</strong></a><br><span class="description">#%3$d</span>', esc_url( $url ), esc_html( $name ), $user_id ) : esc_html( '#' . $user_id );
	}

	/**
	 * Render default columns.
	 *
	 * @param array  $item Row item.
	 * @param string $column_name Column name.
	 * @return string
	 */
	public function column_default( $item, $column_name ) {
		if ( in_array( $column_name, array( 'points', 'balance_after' ), true ) ) {
			return esc_html( wc_format_decimal( $item[ $column_name ] ) );
		}

		if ( in_array( $column_name, array( 'created_at', 'expires_at' ), true ) ) {
			return ! empty( $item[ $column_name ] ) ? esc_html( wc_format_datetime( wc_string_to_datetime( $item[ $column_name ] ) ) ) : '&mdash;';
		}

		if ( 'type' === $column_name ) {
			return esc_html( ucwords( str_replace( '_', ' ', $item['type'] ) ) );
		}

		if ( 'status' === $column_name ) {
			return esc_html( ucfirst( $item['status'] ) );
		}

		if ( 'description' === $column_name ) {
			return wp_kses_post( wp_trim_words( $item['description'], 18 ) );
		}

		return isset( $item[ $column_name ] ) ? esc_html( $item[ $column_name ] ) : '';
	}

	/**
	 * Message for empty table.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No reward point transactions found.', 'asp-upr-ultimate-points-and-rewards-program' );
	}

	/**
	 * Get distinct ledger types.
	 *
	 * @return array
	 */
	private function get_types() {
		global $wpdb;
		$table = ASP_UPR_Schema::ledger_table();
		return $wpdb->get_col( "SELECT DISTINCT type FROM {$table} WHERE type <> '' ORDER BY type ASC" );
	}
}
