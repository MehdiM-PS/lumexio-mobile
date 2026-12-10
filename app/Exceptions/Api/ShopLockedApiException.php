<?php

namespace App\Exceptions\Api;

use Exception;

/**
 * 402: the shop's trial is over or its subscription is inactive, so its data is locked
 * until the owner subscribes again.
 */
class ShopLockedApiException extends Exception {}
