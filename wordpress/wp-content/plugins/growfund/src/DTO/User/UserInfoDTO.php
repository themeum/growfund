<?php

namespace Growfund\DTO\User;

defined( 'ABSPATH' ) || exit;

use Growfund\CastAttributes\StringAttribute;
use Growfund\DTO\DTO;

class UserInfoDTO extends DTO
{
    // Left out of responses by default. Services still read the properties directly.
    protected $excluded_keys = ['username', 'email', 'phone'];

    /**
     * Include the contacts for admins and for the user themselves.
     * Call it once the fields are filled.
     *
     * @return static
     * @since 1.2.2
     */
    public function include_contacts_if_allowed()
    {
        if (growfund_user()->is_admin() || (int) $this->id === (int) growfund_user()->get_id()) {
            return $this->include(['email', 'phone']);
        }

        // A display name is often the email address. Blank, because the UI reads its first letter.
        if (is_email((string) $this->display_name)) {
            $this->display_name = '';
        }

        return $this;
    }

    protected $casts = [
        'id' => StringAttribute::class,
    ];

    /** @var string */
    public $id;

    /** @var string */
    public $first_name;

    /** @var string */
    public $last_name;

    /** @var string */
    public $display_name;

    /** @var string */
    public $email;

    /** @var string */
    public $username;

    /** @var array|null */
    public $image;

    /** @var string|null */
    public $phone;
}
