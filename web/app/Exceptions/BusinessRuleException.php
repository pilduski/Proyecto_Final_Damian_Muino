<?php

namespace App\Exceptions;

use Exception;

/**
 * Regla de la pista incumplida (turno completo, moto averiada, fecha no válida...).
 * Guarda el campo del error para mostrarlo en la web y en el JSON de la API.
 */
class BusinessRuleException extends Exception
{
    public function __construct(
        public readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }
}
