<?php

function csrf_token(): string
{
    return CsrfMiddleware::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . CsrfMiddleware::fieldName() . '" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}