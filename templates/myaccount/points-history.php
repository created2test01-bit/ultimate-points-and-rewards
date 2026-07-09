<?php
/**
 * Points history template.
 *
 * @package UltimatePointsRewards
 *
 * @var float  $balance Balance.
 * @var array  $history History rows.
 * @var string $rank Rank.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="asp-upr-points-history">
	<h2><?php esc_html_e( 'Points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></h2>
	<p class="asp-upr-balance">
		<?php
		printf(
			/* translators: %s points balance. */
			esc_html__( 'Current balance: %s', 'asp-upr-ultimate-points-and-rewards-program' ),
			esc_html( wc_format_decimal( $balance ) )
		);
		?>
	</p>
	<?php if ( $rank ) : ?>
		<p class="asp-upr-rank"><?php echo esc_html( sprintf( __( 'Current rank: %s', 'asp-upr-ultimate-points-and-rewards-program' ), $rank ) ); ?></p>
	<?php endif; ?>
	<table class="shop_table shop_table_responsive asp-upr-history-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Date', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
				<th><?php esc_html_e( 'Type', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
				<th><?php esc_html_e( 'Description', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
				<th><?php esc_html_e( 'Points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
				<th><?php esc_html_e( 'Balance', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
				<th><?php esc_html_e( 'Status', 'asp-upr-ultimate-points-and-rewards-program' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( $history ) : ?>
				<?php foreach ( $history as $row ) : ?>
					<tr>
						<td><?php echo esc_html( wc_format_datetime( wc_string_to_datetime( $row['created_at'] ) ) ); ?></td>
						<td><?php echo esc_html( ucwords( str_replace( '_', ' ', $row['type'] ) ) ); ?></td>
						<td><?php echo wp_kses_post( $row['description'] ); ?></td>
						<td><?php echo esc_html( wc_format_decimal( $row['points'] ) ); ?></td>
						<td><?php echo esc_html( wc_format_decimal( $row['balance_after'] ) ); ?></td>
						<td><?php echo esc_html( ucwords( $row['status'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr><td colspan="6"><?php esc_html_e( 'No point transactions found.', 'asp-upr-ultimate-points-and-rewards-program' ); ?></td></tr>
			<?php endif; ?>
		</tbody>
	</table>
</section>
