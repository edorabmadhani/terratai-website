<?php

namespace App\Exceptions;

use RuntimeException;

/** Token Manager tidak bisa dihubungi atau menjawab galat server. */
class GatewayPwtAiTidakTersedia extends RuntimeException {}
