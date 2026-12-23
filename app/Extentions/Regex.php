<?php

namespace App\Extentions;

abstract class Regex {

    const REGEX_EMAIL = "/^(([^<>()\[\]\\.,;:\s@\"]+(\.[^<>()\[\]\\.,;:\s@\"]+)*)|(\".+\"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/";
    const REGEX_ONLY_NUMBERS = "/^[0-9]+$/";
    const REGEX_ALPHANUMERIC = "/^[a-zA-Z0-9]+$/";
    const REGEX_ALPHANUMERIC_WITH_SPACES = "/^[a-zA-Z0-9\s]+$/";
    const REGEX_ONLY_LETTERS = "/^[a-zA-Z]+$/";
    const REGEX_ONLY_LETTERS_WITH_SPACES = "/^[a-zA-Z\s]+$/";
    const REGEX_ALPHANUMERIC_WITH_CHARS = "/^[a-zA-Z0-9áéíóúÁÉÍÓÚñÑüÜ#\-\.,\w\s;:\"\'\/&#$%()?¿-]+$/";
    const REGEX_CUENTAS = "/^[a-zA-Z0-9\-\s]+$/";
}