<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction;

/**
 * Exception thrown when an instruction is not compatible with the context where it is being used.
 */
class IncompatibleInstructionException extends \RuntimeException {}
