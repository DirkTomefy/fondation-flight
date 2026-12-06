<?php
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<h1>Connexion</h1>

<?php if (!empty($expired)): ?>
  <p class="alert alert-warning" role="alert">Votre session a expiré après 30 minutes d'inactivité. Reconnectez-vous.</p>
<?php endif; ?>

<?php if (!empty($error)): ?>
  <p class="alert alert-error" role="alert"><?= $e($error) ?></p>
<?php endif; ?>

<form method="post" action="/login" novalidate>
  <?= csrf_field() ?>

  <div class="form-group">
    <label for="email">Adresse e-mail</label>
    <input id="email" name="email" type="email" maxlength="150" required autocomplete="email" autofocus
           value="<?= $e($old['email'] ?? '') ?>">
  </div>

  <div class="form-group">
    <label for="password">Mot de passe</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
  </div>

  <button type="submit">Se connecter</button>

  <p>
    <a href="/forgot">Mot de passe oublié ?</a><br>
    Pas encore de compte ? <a href="/register">S'inscrire</a>
  </p>
</form>