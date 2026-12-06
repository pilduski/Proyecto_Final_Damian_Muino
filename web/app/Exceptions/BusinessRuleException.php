<?php

namespace App\Exceptions;

use Exception;

/**
 * Se lanza cuando una operación incumple una regla de negocio de la pista de
 * motocross (turno completo, moto averiada, fecha inválida, etc.).
 *
 * Lleva asociado el nombre del campo que provocó el error para poder
 * mostrarlo junto al input correcto tanto en la web (validación) como en
 * la API (JSON de errores).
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
