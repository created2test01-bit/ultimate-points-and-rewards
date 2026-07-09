<?php
/**
 * Cart redemption template.
 *
 * @package UltimatePointsRewards
 *
 * @var float  $balance Points balance.
 * @var string $nonce AJAX nonce.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="asp-upr-redemption-box">
	<strong><?php esc_html_e( 'Redeem Points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></strong>
	<p>
		<?php
		printf(
			/* translators: %s points balance. */
			esc_html__( 'Available balance: %s', 'asp-upr-ultimate-points-and-rewards-program' ),
			esc_html( wc_format_decimal( $balance ) )
		);
		?>
	</p>
	<label for="asp-upr-redeem-points"><?php esc_html_e( 'Points to redeem', 'asp-upr-ultimate-points-and-rewards-program' ); ?></label>
	<input type="number" id="asp-upr-redeem-points" min="0" step="1" max="<?php echo esc_attr( $balance ); ?>" />
	<button type="button" class="button" data-asp-upr-redeem data-nonce="<?php echo esc_attr( $nonce ); ?>"><?php esc_html_e( 'Apply', 'asp-upr-ultimate-points-and-rewards-program' ); ?></button>
	<span class="asp-upr-redemption-result" aria-live="polite"></span>
</div>
