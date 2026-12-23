<?php

namespace App\Exceptions;

class CustomException extends \Exception
{

    protected string $logMessage;

    /**
     * Summary of __construct
     * @param string $message Mensaje para el usuario final (Cuando $logMessage se encuentra vacio)
     * @param int $code
     * @param mixed $previous
     * @param string $logMessage Mensaje para el log interno del sistema
     */
    public function __construct(string $message = "", int $code = 0, ?\Throwable $previous = null, string $logMessage = "")
    {
        $this->logMessage = $logMessage;
        parent::__construct($message, $code, $previous);
    }

    final public function getLogMessage(): string
    {
        return $this->logMessage;
    }
}
