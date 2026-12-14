<?php

namespace App\Services;

use RuntimeException;

/** The store answered "no route": the endpoint (or the plugin adding it) is not installed. */
class WooEndpointMissing extends RuntimeException {}
