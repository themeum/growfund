<?php

namespace Growfund\DTO\Comment;

defined( 'ABSPATH' ) || exit;



class CommentFilterDTO {
    /** Comments shown at first and added by each "Load more". */
    const PER_PAGE = 10;

    /** The same for the replies under one comment. */
    const REPLIES_PER_PAGE = 5;

    /** @var int */
    public $page = 1;

    /** @var int */
    public $limit = self::PER_PAGE;

    /** @var int */
    public $parent = 0;

    /** @var int */
    public $post_id;

    /** @var string */
    public $orderby = 'date';

    /** @var string */
    public $order = 'DESC';

    /** @var string 'hold','spam,'trash','approve','all' */
    public $status = 'approve';

    /** @var string 'comment','update_comment' */
    public $comment_type = 'comment';
}
