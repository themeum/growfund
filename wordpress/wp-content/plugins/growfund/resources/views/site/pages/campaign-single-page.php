<?php
/**
 * @var Growfund\Views\Pages\CampaignSinglePage $campaign_single_page
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Views\Components\Campaign\CampaignCard;
use Growfund\Views\Components\Campaign\CampaignPledgeModal;
use Growfund\Views\Components\UI\Modal;
use Growfund\Views\Components\CheckoutFailedToaster;
use Growfund\Views\Components\CheckoutSuccessfulToaster;
use Growfund\Views\Components\PaymentSuccessToaster;

?>

<div class="growfund-campaign-single-page">
    <?php include __DIR__ . (growfund_app()->is_donation_mode() ? '/campaign-single-donation.php' : '/campaign-single-reward.php'); ?>
    <?php if (!empty($campaign_single_page->recommended_campaigns)) : ?>
        <section class="growfund-campaign-single-page-growfund-recommendations">
            <div class="growfund-campaign-single-page-growfund-recommendations-header">
                <h2 class="growfund-campaign-single-page-growfund-recommendations-title">
                    <?php echo esc_html__('We also recommend', 'growfund'); ?>
                </h2>
                <a
                    href="<?php echo esc_url(growfund_campaign_archive_url()); ?>"
                    class="growfund-campaign-single-page-growfund-recommendations-explore"
                >
                    <?php echo esc_html__('Explore more', 'growfund'); ?>
                    <span class="growfund-campaign-single-page-growfund-explore-icon">
                        <?php growfund_echo_safe_html($campaign_single_page->get_svg_icon('assets/site/icon/arrow-right-circle.svg')); ?>
                    </span>
                </a>
            </div>
            <div class="growfund-campaign-single-page-growfund-recommendations-grid">
                    <?php
					foreach ($campaign_single_page->recommended_campaigns as $growfund_recommended_campaign) {
						$growfund_recommended_campaign_card = new CampaignCard();
                        $growfund_recommended_campaign_card->campaign = $growfund_recommended_campaign;
                        growfund_render($growfund_recommended_campaign_card);
					}
                        
                    ?>
            
            </div>
        </section>
    <?php endif; ?>

    <?php
	if (!growfund_app()->is_donation_mode() && $campaign_single_page->campaign->is_launched && !$campaign_single_page->campaign->is_ended) {
		$growfund_modal = new Modal();
        $growfund_modal->id = 'growfund_pledge_modal';
        $growfund_modal->title = __('Back this campaign', 'growfund');
        $growfund_modal->classname = 'growfund-campaign-single-page-back-campaign-modal';
        $growfund_modal->show_footer = false;
        $growfund_modal->header_icon = 'assets/site/icon/gift.svg';
        
        $growfund_pledge = new CampaignPledgeModal();
        $growfund_pledge->campaign = $campaign_single_page->campaign;
        $growfund_pledge->rewards = $campaign_single_page->rewards;

        $growfund_modal->body_content = growfund_get_html($growfund_pledge);

		growfund_render($growfund_modal);
	}
        
	?>


<?php

if ($campaign_single_page->has_toaster) {
	if (growfund_app()->is_donation_mode()) {
		$growfund_donation_toaster = new Modal();
		$growfund_donation_toaster->classname = 'is-active';
		$growfund_donation_toaster->show_footer = false;
		$growfund_donation_toaster->show_header = false;

        if (!empty($campaign_single_page->donation)) {
			$growfund_donation_success = new PaymentSuccessToaster();
			$growfund_donation_success->donation = $campaign_single_page->donation;
			$growfund_donation_toaster->body_content = growfund_get_html($growfund_donation_success);
        } else {
            $growfund_failed_toaster = new CheckoutFailedToaster();
            $growfund_failed_toaster->campaign_id = $campaign_single_page->campaign->id;
            $growfund_donation_toaster->body_content = growfund_get_html($growfund_failed_toaster);
        }

		growfund_render($growfund_donation_toaster);
	} else {
		$growfund_pledge_toaster = new Modal();
		$growfund_pledge_toaster->classname = 'is-active';
		$growfund_pledge_toaster->show_footer = false;
		$growfund_pledge_toaster->show_header = false;

        if (!empty($campaign_single_page->pledge)) {
			$growfund_pledge_success = new CheckoutSuccessfulToaster();
			$growfund_pledge_success->pledge = $campaign_single_page->pledge;
			$growfund_pledge_toaster->body_content = growfund_get_html($growfund_pledge_success);
        } else {
            $growfund_failed_toaster = new CheckoutFailedToaster();
            $growfund_failed_toaster->campaign_id = $campaign_single_page->campaign->id;
            $growfund_pledge_toaster->body_content = growfund_get_html($growfund_failed_toaster);
        }

		growfund_render($growfund_pledge_toaster);
    }
}


    
?>

</div>
    