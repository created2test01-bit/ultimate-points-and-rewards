<?php defined( 'ABSPATH' ) || exit; ?>
<p><?php echo esc_html( sprintf( __( 'Hi %s,', 'asp-upr-ultimate-points-and-rewards-program' ), $customer_name ) ); ?></p>
<p><?php echo esc_html( sprintf( __( '%1$s points expire on %2$s.', 'asp-upr-ultimate-points-and-rewards-program' ), $points_expiring, $expiry_date ) ); ?></p>
<p><a href="<?php echo esc_url( $redeem_url ); ?>"><?php esc_html_e( 'Redeem points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a></p>
