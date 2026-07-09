<?php defined( 'ABSPATH' ) || exit; ?>
<p><?php echo esc_html( sprintf( __( 'Hi %s,', 'asp-upr-ultimate-points-and-rewards-program' ), $customer_name ) ); ?></p>
<p><?php esc_html_e( 'You earned reward points.', 'asp-upr-ultimate-points-and-rewards-program' ); ?></p>
<p><?php echo esc_html( sprintf( __( 'Current balance: %s', 'asp-upr-ultimate-points-and-rewards-program' ), $points_balance ) ); ?></p>
<p><a href="<?php echo esc_url( $redeem_url ); ?>"><?php esc_html_e( 'View points', 'asp-upr-ultimate-points-and-rewards-program' ); ?></a></p>
