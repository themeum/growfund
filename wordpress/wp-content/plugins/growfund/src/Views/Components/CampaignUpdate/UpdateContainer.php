<?php

namespace Growfund\Views\Components\CampaignUpdate;

use Growfund\DTO\CampaignPost\CampaignPostDTO;
use Growfund\View;

defined( 'ABSPATH' ) || exit;

class UpdateContainer extends View {

    /** @var string */
    public $campaign_id;

    /** @var CampaignPostDTO[] */
	public $updates = [];


    /** @var string */
    public $id;


    protected function get_template_dir() {
        return 'site/components/campaign-update';
    }

    protected function enqueue_styles()
    {
        foreach (['comment-container', 'comment', 'comment-reply', 'comment-box'] as $name) {
            wp_enqueue_style(
                'growfund-' . $name . '-styles',
                GROWFUND_DIR_URL . 'resources/assets/site/styles/components/comments/' . $name . '.css',
                ['growfund-main-styles'],
                GROWFUND_VERSION
            );
        }
    }

	protected function enqueue_scripts() {
        foreach (['comment' => 'growfund-comment-script', 'comment-box' => 'growfund-comment-box-script'] as $name => $handle) {
            wp_enqueue_script($handle, GROWFUND_DIR_URL . 'resources/assets/site/scripts/components/comments/' . $name . '.js', ['growfund-core'], GROWFUND_VERSION, true);
        }
       
        wp_enqueue_script(
			'growfund-update-container-scripts',
			GROWFUND_DIR_URL . 'resources/assets/site/scripts/components/campaign-update/update-container.js',
			['growfund-core'],
			GROWFUND_VERSION,
			true
        );
    }
    public $casts = [
        'updates.*' => CampaignPostDTO::class
    ];
}
