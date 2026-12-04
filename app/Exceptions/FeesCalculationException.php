<?php

namespace App\Exceptions;

use Exception;

class FeesCalculationException extends Exception
{


  public function __construct(
    string     $message = "An error occurred during fees calculation",
    int        $code = 0,
    ?Exception $previous = null
  )
  {
    parent::__construct($message, $code, $previous);
  }



  public function __toString(): string
  {
    return __CLASS__ . ": [{$this->code}]: {$this->message}";
  }



  public function context(): array
  {
    return [
      'code' => $this->code,
      'file' => $this->getFile(),
      'line' => $this->getLine(),
      'trace' => $this->getTraceAsString(),
    ];
  }
}
