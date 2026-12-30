<style>
  body { background: #2a475f; }
  .cp-wrapper { min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 24px 16px; font-family: "Open Sans", sans-serif; }
  .cp-card { width: 100%; max-width: 380px; background: #fff; border-radius: 2px 2px 5px 5px; box-shadow: 0 1px 5px rgba(0, 0, 0, .3); overflow: hidden; }
  .cp-body { padding: 20px 20px 24px; }
  .cp-body h1 { font-size: 18px; font-weight: bold; margin: 0; color: #444; }
  .cp-intro { margin: 10px 0 20px; line-height: 1.5; }
  .cp-field + .cp-field { margin-top: 16px; }
  .cp-field input { width: 100%; padding: 12px 10px; font-size: 16px; color: #333; border: 1px solid #8c8c8c; border-radius: 2px; }
  .cp-field input[aria-invalid="true"] { border-color: #b3261e; }
  .cp-hint { margin: 5px 0 0; color: #555; }
  .cp-error { margin: 5px 0 0; color: #b3261e; }
  .cp-submit { display: block; width: 100%; padding: 16px; border: 0; background: #1769aa; color: #fff; font-size: 15px; font-weight: bold; }
  .cp-submit:hover { background: #125688; }
  .cp-logout { margin: 18px 0 0; }
  .cp-logout a { color: #fff; text-decoration: underline; }
  .cp-wrapper :focus-visible { outline: 3px solid #ffb300; outline-offset: 2px; }
  .cp-wrapper .cp-submit:focus-visible { outline-offset: -5px; }
</style>

<?php
$fields = array(
    'old_password'    => 'current-password',
    'new_password'    => 'new-password',
    'repeat_password' => 'new-password',
);
$focus = $errors ? key($errors) : 'old_password';
?>
<div class="cp-wrapper">
  <?= form_open('users/password', array('id' => 'frm_password', 'class' => 'cp-card')) ?>
    <div class="cp-body">
      <h1><?= lang('users_change_password_title') ?></h1>
      <p class="cp-intro"><?= lang('users_change_password_intro') ?></p>
      <?php if ($save_error): ?>
        <p class="cp-error" role="alert"><?= $save_error ?></p>
      <?php endif; ?>
      <?php foreach ($fields as $name => $autocomplete): ?>
        <div class="cp-field">
          <label for="<?= $name ?>"><?= lang('users_' . $name) ?></label>
          <input type="password" id="<?= $name ?>" name="<?= $name ?>" maxlength="100" autocomplete="<?= $autocomplete ?>" required
            <?= isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="' . $name . '_error"' : ($name === 'new_password' ? 'aria-describedby="new_password_hint"' : '') ?>
            <?= $name === $focus ? 'autofocus' : '' ?>>
          <?php if (isset($errors[$name])): ?>
            <p class="cp-error" id="<?= $name ?>_error"><?= lang($errors[$name]) ?></p>
          <?php elseif ($name === 'new_password'): ?>
            <p class="cp-hint" id="new_password_hint"><?= lang('users_password_rule') ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <button type="submit" class="cp-submit"><?= lang('users_btn_change_password') ?></button>
  <?= form_close() ?>
  <p class="cp-logout"><a href="<?= site_url('logout') ?>">Logout</a></p>
</div>
