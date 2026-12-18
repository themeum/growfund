<?php
/**
 * After the last section: everyone who works on the campaign.
 * Both modes include this, so the page reads in the same order whichever one is on.
 *
 * Expects $campaign_single_page, $growfund_campaign, $growfund_fundraiser, $growfund_name,
 * $growfund_location and $growfund_avatar_for from the page that includes it.
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Supports\Arr;
use Growfund\Supports\Terms;
use Growfund\Taxonomies\Tag;
?>
<?php // The fundraiser is named under the photos, so this is only for those who work with them. ?>
<?php if ($growfund_name && $growfund_campaign->show_collaborator_list && !empty($campaign_single_page->collaborators)) : ?>
    <section class="growfund-donation-section">
        <h2><?php esc_html_e('Who runs this', 'growfund'); ?></h2>
        <?php
        $growfund_people = array_merge([$growfund_fundraiser], $campaign_single_page->collaborators ?? []);
        foreach ($growfund_people as $growfund_index => $growfund_person) :
            ?>
            <div class="growfund-donation-person">
                <?php $growfund_avatar_for($growfund_person); ?>
                <p>
                    <strong><?php echo esc_html($growfund_person->display_name); ?></strong>
                    <span><?php echo esc_html(0 === $growfund_index ? __('Fundraiser', 'growfund') : __('Collaborator', 'growfund')); ?></span>
                </p>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
