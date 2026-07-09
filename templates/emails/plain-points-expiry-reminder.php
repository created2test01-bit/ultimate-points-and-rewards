<?php defined( 'ABSPATH' ) || exit; ?>
<?php echo esc_html( sprintf( __( 'Hi %s,', 'asp-upr-ultimate-points-and-rewards-program' ), $customer_name ) ); ?>

<?php echo esc_html( sprintf( __( '%1$s points expire on %2$s.', 'asp-upr-ultimate-points-and-rewards-program' ), $points_expiring, $expiry_date ) ); ?>
<?php echo esc_url( $redeem_url ); ?>
