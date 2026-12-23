<?php

namespace App\Mail;

use Egulias\EmailValidator\EmailValidator;
use Egulias\EmailValidator\Validation\EmailValidation;

class PlainEmailValidator extends EmailValidator
{
    public function isValid($email, EmailValidation $emailValidation)
    {
        if (!is_string($email) || strpos($email, '@') === false) {
            return false;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            return true;
        }

        return preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+$/', $email) === 1;
    }
}
