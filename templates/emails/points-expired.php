<?php defined( 'ABSPATH' ) || exit; ?>
<p><?php echo esc_html( sprintf( __( 'Hi %s,', 'asp-upr-ultimate-points-and-rewards-program' ), $customer_name ) ); ?></p>
<p><?php echo esc_html( sprintf( __( '%s points have expired.', 'asp-upr-ultimate-points-and-rewards-program' ), $points_expiring ) ); ?></p>
<p><?php echo esc_html( sprintf( __( 'Current balance: %s', 'asp-upr-ultimate-points-and-rewards-program' ), $points_balance ) ); ?></p>
