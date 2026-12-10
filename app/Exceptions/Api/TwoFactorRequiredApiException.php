<?php

namespace App\Exceptions\Api;

/**
 * 422 on /auth/login with `two_factor_required: true`: the account has two-factor
 * authentication on, so the same credentials must be sent again with a `code` or a
 * `recovery_code`.
 */
class TwoFactorRequiredApiException extends ValidationApiException {}
