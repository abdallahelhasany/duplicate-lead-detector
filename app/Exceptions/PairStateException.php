<?php

namespace App\Exceptions;

use RuntimeException;

/** The requested review action does not fit the current state of the pair or its leads. */
class PairStateException extends RuntimeException {}
