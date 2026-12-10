<?php

namespace App\Exceptions\Api;

use Exception;

/**
 * 403: the member's shop role lacks the page level the call needs (read for GET, edit
 * otherwise), or the shop's plan does not include the feature.
 */
class AccessDeniedApiException extends Exception {}
