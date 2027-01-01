<?php

namespace Growfund\Exceptions;

defined( 'ABSPATH' ) || exit;

use Exception;
use Growfund\Http\Response;

/**
 * Exception thrown when a authorization fails.
 *
 * @since 1.0.0
 */
class AuthorizationException extends Exception
{
    public function __construct($message = "", $code = Response::FORBIDDEN, $previous = null)
    {
        return parent::__construct($message, $code, $previous);
    }
}
