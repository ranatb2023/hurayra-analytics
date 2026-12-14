<?php

namespace App\Services;

use RuntimeException;

/** A BigQuery Google Ads failure whose message this app wrote, so it is safe to show. */
class BigQueryAdsError extends RuntimeException {}
