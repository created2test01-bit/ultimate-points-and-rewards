<?php defined( 'ABSPATH' ) || exit; ?>
<?php echo esc_html( sprintf( __( 'Hi %s,', 'asp-upr-ultimate-points-and-rewards-program' ), $customer_name ) ); ?>

<?php echo esc_html( sprintf( __( '%s points have expired.', 'asp-upr-ultimate-points-and-rewards-program' ), $points_expiring ) ); ?>
<?php echo esc_html( sprintf( __( 'Current balance: %s', 'asp-upr-ultimate-points-and-rewards-program' ), $points_balance ) ); ?>
