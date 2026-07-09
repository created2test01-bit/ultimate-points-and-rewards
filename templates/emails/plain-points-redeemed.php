<?php defined( 'ABSPATH' ) || exit; ?>
<?php echo esc_html( sprintf( __( 'Hi %s,', 'asp-upr-ultimate-points-and-rewards-program' ), $customer_name ) ); ?>

<?php esc_html_e( 'Your reward points were redeemed successfully.', 'asp-upr-ultimate-points-and-rewards-program' ); ?>
<?php echo esc_html( sprintf( __( 'Current balance: %s', 'asp-upr-ultimate-points-and-rewards-program' ), $points_balance ) ); ?>
