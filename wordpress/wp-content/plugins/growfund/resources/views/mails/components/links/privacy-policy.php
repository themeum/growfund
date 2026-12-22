<?php

defined( 'ABSPATH' ) || exit;

$growfund_privacy_url = growfund_privacy_policy_url();

if ($growfund_privacy_url === '') {
    return;
}

?>

<a href="<?php echo esc_url($growfund_privacy_url); ?>" target="_blank" style="font-size:16px;line-height:24px;color:#0055FF"><?php echo esc_html__('Privacy Policy', 'growfund'); ?></a>