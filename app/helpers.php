<?php
function view(string $name, array $data = []): void
{
    Flight::render($name, $data, 'content');
    Flight::render('layout', $data);        
}

function csrf_token(): string
{
    return \App\middlewares\CsrfMiddleware::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . \App\middlewares\CsrfMiddleware::fieldName() . '" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}


/*
!Remarque pour tsimbina voici comment on l'utilise :
<form method="post" action="/expenses">
  <?= csrf_field() ?>
  ...
</form>
*/