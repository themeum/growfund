<?php
/**
 * What the pledge form sends that nobody types: the option and the chosen reward.
 *
 * @var Growfund\Checkout\PledgeSections $s
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Pledge\PledgeOption;
?>
<input type="hidden" name="pledge_option" value="<?php echo esc_attr($s->has_reward ? PledgeOption::WITH_REWARDS : PledgeOption::WITHOUT_REWARDS); ?>" />
<?php if ($s->has_reward) : ?>
    <input type="hidden" name="reward_id" value="<?php echo esc_attr($s->reward->id); ?>" data-pledge-amount="<?php echo esc_attr($s->reward->amount); ?>" id="growfund_reward_id" />
<?php endif; ?>
