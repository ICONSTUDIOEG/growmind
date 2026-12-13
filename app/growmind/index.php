<?php
require __DIR__.'/common.php';
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: ./'); exit;
}
$error = '';
$lockedMessage = t('وصول المراجعة موقوف مؤقتًا. تواصل مع ICON Studio.', 'Review access is paused. Please contact ICON Studio.', true);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $name = is_string($_POST['name'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $_POST['name']) ?? '') : '';
    $role = null;
    // Studio first, so a shared legacy password keeps full studio access.
    foreach (['studio','client'] as $candidate)
        if ($role === null && gm_password_matches($candidate, $password)) $role = $candidate;
    $locked = $role === 'client' && gm_client_locked();
    if ($locked) {
        $error = $lockedMessage;
    } elseif ($role !== null && ($name === '' || mb_strlen($name) > 40)) {
        $error = t('اكتب اسمك (حتى 40 حرفًا) علشان الفريق يعرف مين كتب كل ملاحظة.', 'Enter your name (up to 40 characters) so the team knows who wrote each note.', true);
    } elseif ($role !== null) {
        session_regenerate_id(true);
        $_SESSION['role'] = $role;
        $_SESSION['key'] = gm_credentials()[$role]['id'];
        $_SESSION['name'] = $name;
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        header('Location: '.($role === 'client' ? 'review.php' : './')); exit;
    } else {
        usleep(500000);
        $error = t('تعذّر الدخول. راجع كلمة مرور المشروع مع الاستوديو.', 'Sign-in failed. Check the project password with the studio.', true);
    }
}
$role = gm_role();
if ($role === null && $error === '' && ($_SESSION['role'] ?? '') === 'client' && gm_client_locked()) $error = $lockedMessage;
if ($role === 'client') { header('Location: review.php'); exit; }
if ($role === null) { ?>
<!doctype html><html lang="<?=gm_lang()?>" dir="<?=gm_dir()?>"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>GrowMind | <?=t('دخول المشروع','Project sign-in')?></title><?=gm_brand_head()?><style>*{box-sizing:border-box}body{background:#122a39;color:#f6f3eb;font:18px/1.8 Tahoma,Arial,sans-serif;margin:0;min-height:100vh;display:grid;place-items:center}main{width:min(88vw,400px)}small{color:#a7dace}h1{margin:.35em 0}label{display:block;margin-top:.6em}input,button{display:block;width:100%;border:0;border-radius:8px;padding:12px;font:inherit;margin:.4em 0}button{background:#aee5ce;color:#12372d;cursor:pointer;margin-top:1em;font-weight:bold}.gm-login{border-radius:12px;margin:0 0 18px;padding:12px 14px;border:0}.gm-login .gm-wordmark{height:auto;width:72%}.gm-login .gm-icon img{height:66px}.gm-login .gm-lang{margin-inline-end:10px}p[role=alert]{color:#ffd7a8;min-height:1.8em}</style><main><div class="gm-brand gm-login"><img class="gm-wordmark" src="brand/growmind.png" alt="GrowMind — Learn · Build · Innovate" width="960" height="184"><?=gm_lang_switch()?><div class="gm-icon"><img src="brand/icon-studio.png" alt="ICON Studio" width="185" height="240"></div></div><small lang="en">GrowMind City · ICON Studio</small><h1><?=t('مساحة مراجعة المشروع','Project review space')?></h1><form method="post"><label><?=t('اسمك','Your name')?><input name="name" id="name" required maxlength="40" autocomplete="name" value="<?=htmlspecialchars(is_string($_POST['name'] ?? null) ? $_POST['name'] : '')?>"></label><label><?=t('كلمة مرور المشروع','Project password')?><input name="password" type="password" required autocomplete="current-password"></label><button><?=t('دخول','Sign in')?></button></form><p role="alert"><?=htmlspecialchars($error)?></p></main><script>try{const n=document.getElementById('name');if(!n.value)n.value=localStorage.getItem('gm-name')||'';n.form.addEventListener('submit',()=>{try{localStorage.setItem('gm-name',n.value.trim())}catch(e){}})}catch(e){}</script></html>
<?php exit; }
require __DIR__.'/studio.php';
