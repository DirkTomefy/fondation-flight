<?php
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<h1>Créer un compte</h1>

<form method="post" action="/register" novalidate>
  <?= csrf_field() ?>

  <div class="form-group">
    <label for="name">Nom</label>
    <input id="name" name="name" type="text" maxlength="80" required
           value="<?= $e($old['name'] ?? '') ?>"
           class="<?= isset($errors['name']) ? 'invalid' : '' ?>">
    <?php if (isset($errors['name'])): ?>
      <p class="field-error"><?= $e($errors['name']) ?></p>
    <?php endif; ?>
  </div>

  <div class="form-group">
    <label for="email">Adresse e-mail</label>
    <input id="email" name="email" type="email" maxlength="150" required autocomplete="email"
           value="<?= $e($old['email'] ?? '') ?>"
           class="<?= isset($errors['email']) ? 'invalid' : '' ?>">
    <?php if (isset($errors['email'])): ?>
      <p class="field-error"><?= $e($errors['email']) ?></p>
    <?php endif; ?>
  </div>

  <div class="form-group">
    <label for="password">Mot de passe <small>(8 caractères minimum)</small></label>
    <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"
           class="<?= isset($errors['password']) ? 'invalid' : '' ?>">
    <?php if (isset($errors['password'])): ?>
      <p class="field-error"><?= $e($errors['password']) ?></p>
    <?php endif; ?>
  </div>

  <div class="form-group">
    <label for="password_confirm">Confirmer le mot de passe</label>
    <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password"
           class="<?= isset($errors['password_confirm']) ? 'invalid' : '' ?>">
    <?php if (isset($errors['password_confirm'])): ?>
      <p class="field-error"><?= $e($errors['password_confirm']) ?></p>
    <?php endif; ?>
  </div>

  <button type="submit">S'inscrire</button>
  <p>Déjà inscrit ? <a href="/login">Se connecter</a></p>
</form>