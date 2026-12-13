<?php
require __DIR__.'/common.php';
if (!authorized()) { header('Location: ./'); exit; }

const GM_MIN_PASSWORD = 12;
$csrf = (string)($_SESSION['csrf'] ?? '');
$me = (string)($_SESSION['name'] ?? '');
$notice = ''; $error = '';

function gm_stamp(string $what): void {
    gm_setting_set($what.'_by', (string)($_SESSION['name'] ?? ''));
    gm_setting_set($what.'_at', gmdate('Y-m-d H:i').' UTC');
}

function gm_new_password(string $role): ?string {
    $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
    $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
    if (mb_strlen($new) < GM_MIN_PASSWORD) throw new InvalidArgumentException(t('كلمة المرور لازم تكون ','The password must be at least ',true).GM_MIN_PASSWORD.t(' حرفًا على الأقل.',' characters.',true));
    if ($new !== $confirm) throw new InvalidArgumentException(t('كلمتا المرور غير متطابقتين.','The two passwords don’t match.',true));
    $other = $role === 'studio' ? 'client' : 'studio';
    if (gm_password_matches($other, $new)) throw new InvalidArgumentException(t('لازم تختلف كلمة مرور الاستوديو عن كلمة مرور العميل.','The studio and client passwords must be different.',true));
    return $new;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($csrf === '' || !hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) throw new InvalidArgumentException(t('انتهت صلاحية الصفحة. حدّثها وحاول مرة أخرى.','This page has expired. Refresh it and try again.',true));
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'lock') {
            gm_setting_set('client_locked', '1'); gm_stamp('client_locked');
            $notice = t('تم إيقاف وصول العميل. أي جلسة مفتوحة له خرجت الآن.','Client access paused. Any open client session has been signed out.',true);
        } elseif ($action === 'unlock') {
            gm_setting_set('client_locked', null); gm_stamp('client_unlocked');
            $notice = t('تم فتح وصول العميل.','Client access reopened.',true);
        } elseif ($action === 'client_password') {
            gm_setting_set('client_hash', password_hash(gm_new_password('client'), PASSWORD_DEFAULT)); gm_stamp('client_password');
            $notice = t('تم تغيير كلمة مرور العميل. أرسلها له بنفسك؛ الجلسات القديمة خرجت.','Client password changed. Send it to them yourself; old sessions were signed out.',true);
        } elseif ($action === 'client_reset') {
            gm_setting_set('client_hash', null); gm_stamp('client_password');
            $notice = t('رجعت كلمة مرور العميل إلى كلمة مرور السيرفر.','The client password is back to the server password.',true);
        } elseif ($action === 'studio_password') {
            $current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
            if (!gm_password_matches('studio', $current)) { usleep(500000); throw new InvalidArgumentException(t('كلمة مرور الاستوديو الحالية غير صحيحة.','The current studio password is incorrect.',true)); }
            gm_setting_set('studio_hash', password_hash(gm_new_password('studio'), PASSWORD_DEFAULT)); gm_stamp('studio_password');
            $_SESSION['key'] = gm_credentials()['studio']['id']; // keep this session; every other studio session signs out
            $notice = t('تم تغيير كلمة مرور الاستوديو. باقي جلسات الاستوديو خرجت.','Studio password changed. Other studio sessions were signed out.',true);
        } else {
            throw new InvalidArgumentException(t('إجراء غير معروف.','Unknown action.',true));
        }
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = t('تعذّر الحفظ على السيرفر. لم يتغير شيء.','Couldn’t save on the server. Nothing changed.',true);
    }
}

$s = gm_settings(true);
$locked = gm_client_locked();
$clientSource = ($s['client_hash'] ?? '') !== '' ? t('مُعدّلة من هذه الصفحة','set on this page',true) : (gm_credentials()['client'] ? t('كلمة مرور السيرفر','server password',true) : t('غير مضبوطة','not set',true));
$studioSource = ($s['studio_hash'] ?? '') !== '' ? t('مُعدّلة من هذه الصفحة','set on this page',true) : t('كلمة مرور السيرفر','server password',true);
function stamp(array $s, string $what): string {
    return isset($s[$what.'_at']) ? htmlspecialchars($s[$what.'_at'].(($s[$what.'_by'] ?? '') !== '' ? ' · '.$s[$what.'_by'] : '')) : '—';
}
$h = fn($v) => htmlspecialchars((string)$v);
?>
<!doctype html><html lang="<?=gm_lang()?>" dir="<?=gm_dir()?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>GrowMind | <?=t('كلمات المرور ووصول العميل','Passwords and client access')?></title><?=gm_brand_head()?>
<style>
:root{--ink:#14263c;--teal:#16776c;--paper:#f3f4f1;--warn:#a5401f}*{box-sizing:border-box}
body{margin:0;font-family:Tahoma,Arial,sans-serif;color:var(--ink);background:var(--paper);line-height:1.8}
header{background:#10293b;color:#fff;padding:22px 4vw}header h1{margin:0;font-size:clamp(23px,3.5vw,34px)}header a{color:#aee5ce;margin-left:16px}
main{max-width:860px;margin:auto;padding:22px 16px 60px}
.box{background:#fff;border:1px solid #dce4e0;border-radius:16px;padding:20px;margin:0 0 18px;box-shadow:0 6px 24px #192c3710}
h2{margin:0 0 6px;font-size:21px}p{margin:4px 0}small{color:#5a6b74}
label{display:block;font-size:14px;font-weight:bold;margin:10px 0 3px}
input{width:100%;font:inherit;border:1px solid #bfcfc9;border-radius:9px;padding:9px;background:#fbfcfb;color:var(--ink)}
button{font:inherit;cursor:pointer;border:0;border-radius:9px;padding:9px 16px;background:var(--teal);color:#fff;margin-top:12px}
button.ghost{background:#e6efec;color:var(--ink)}button.danger{background:var(--warn)}
.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}.row>*{flex:1 1 200px}
.state{display:inline-block;border-radius:20px;padding:2px 12px;font-weight:bold;font-size:14px}
.on{background:#dcf0ea;color:#135e55}.off{background:#fbe1d7;color:var(--warn)}
.msg{border-radius:12px;padding:11px 16px;margin:0 0 16px}.ok{background:#dcf0ea}.bad{background:#fbe1d7}
code{background:#eef3f1;padding:1px 6px;border-radius:6px;direction:ltr;display:inline-block}
</style></head><body><?=gm_brand_bar()?>
<header><h1><?=t('كلمات المرور ووصول العميل','Passwords and client access')?></h1><nav><a href="./"><?=t('رجوع للاستوديو','Back to the studio')?></a><a href="review.php"><?=t('ملاحظات العميل','Client notes')?></a><a href="scenes.php"><?=t('السيناريو','Script')?></a><a href="brainstorm.php"><?=t('جلسات العصف الذهني','Brainstorming')?></a><a href="./?logout=1"><?=t('خروج','Sign out')?></a></nav></header>
<main>
<?php if ($notice) { ?><p class="msg ok" role="status"><?=$h($notice)?></p><?php } ?>
<?php if ($error) { ?><p class="msg bad" role="alert"><?=$h($error)?></p><?php } ?>

<section class="box" id="access">
  <h2><?=t('وصول العميل','Client access')?></h2>
  <p><?=t('الحالة:','Status:')?> <span class="state <?=$locked ? 'off' : 'on'?>"><?=$locked ? t('موقوف','Paused') : t('مفتوح','Open')?></span></p>
  <p><small><?=t('الإيقاف يُخرج العميل فورًا ويمنعه من الدخول حتى تفتحه. ملاحظاته المحفوظة تبقى كما هي. آخر إيقاف:','Pausing signs the client out at once and blocks sign-in until you reopen. Their saved notes stay as they are. Last paused:')?> <?=stamp($s,'client_locked')?> · <?=t('آخر فتح:','Last reopened:')?> <?=stamp($s,'client_unlocked')?></small></p>
  <form method="post"><input type="hidden" name="csrf" value="<?=$h($csrf)?>">
    <?php if ($locked) { ?><button name="action" value="unlock"><?=t('فتح وصول العميل','Reopen client access')?></button>
    <?php } else { ?><button class="danger" name="action" value="lock" onclick="return confirm('<?=t('إيقاف وصول العميل الآن؟','Pause client access now?')?>')"><?=t('إيقاف وصول العميل','Pause client access')?></button><?php } ?>
  </form>
</section>

<section class="box" id="client">
  <h2><?=t('كلمة مرور العميل','Client password')?></h2>
  <p><small><?=t('المصدر الحالي:','Current source:')?> <?=$h($clientSource)?> · <?=t('آخر تغيير:','Last changed:')?> <?=stamp($s,'client_password')?></small></p>
  <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?=$h($csrf)?>"><input type="hidden" name="action" value="client_password">
    <div class="row">
      <div><label for="cnew"><?=t('كلمة المرور الجديدة (','New password (')?><?=GM_MIN_PASSWORD?><?=t(' حرفًا على الأقل)','+ characters)')?></label><input id="cnew" name="new" type="text" minlength="<?=GM_MIN_PASSWORD?>" required autocomplete="off" spellcheck="false" dir="ltr"></div>
      <div><label for="cconfirm"><?=t('تأكيدها','Confirm')?></label><input id="cconfirm" name="confirm" type="text" minlength="<?=GM_MIN_PASSWORD?>" required autocomplete="off" spellcheck="false" dir="ltr"></div>
    </div>
    <button type="button" class="ghost" id="gen"><?=t('توليد كلمة مرور قوية','Generate a strong password')?></button>
    <button><?=t('حفظ كلمة مرور العميل','Save client password')?></button>
  </form>
  <?php if (($s['client_hash'] ?? '') !== '') { ?>
  <form method="post"><input type="hidden" name="csrf" value="<?=$h($csrf)?>"><button class="ghost" name="action" value="client_reset" onclick="return confirm('<?=t('الرجوع لكلمة مرور السيرفر؟','Go back to the server password?')?>')"><?=t('الرجوع لكلمة مرور السيرفر','Use the server password')?></button></form>
  <?php } ?>
  <p><small><?=t('الكلمة الجديدة لا تُعرض مرة أخرى بعد الحفظ؛ انسخها وأرسلها للعميل قبل الحفظ.','The new password is not shown again after saving; copy it and send it to the client first.')?></small></p>
</section>

<section class="box" id="studio">
  <h2><?=t('كلمة مرور الاستوديو','Studio password')?></h2>
  <p><small><?=t('المصدر الحالي:','Current source:')?> <?=$h($studioSource)?> · <?=t('آخر تغيير:','Last changed:')?> <?=stamp($s,'studio_password')?></small></p>
  <form method="post"><input type="hidden" name="csrf" value="<?=$h($csrf)?>"><input type="hidden" name="action" value="studio_password">
    <label for="scur"><?=t('كلمة المرور الحالية','Current password')?></label><input id="scur" name="current" type="password" required autocomplete="current-password">
    <div class="row">
      <div><label for="snew"><?=t('الجديدة (','New (')?><?=GM_MIN_PASSWORD?><?=t(' حرفًا على الأقل)','+ characters)')?></label><input id="snew" name="new" type="password" minlength="<?=GM_MIN_PASSWORD?>" required autocomplete="new-password"></div>
      <div><label for="sconfirm"><?=t('تأكيدها','Confirm')?></label><input id="sconfirm" name="confirm" type="password" minlength="<?=GM_MIN_PASSWORD?>" required autocomplete="new-password"></div>
    </div>
    <button><?=t('حفظ كلمة مرور الاستوديو','Save studio password')?></button>
  </form>
  <p><small><?=t('لو نسيتها: كلمة مرور السيرفر القديمة لا تعمل بعد التغيير. الاسترجاع يتم من السيرفر بحذف الإعداد','If you forget it: the old server password stops working after a change. Recovery is done on the server by deleting the setting')?> <code>studio_hash</code>.</small></p>
</section>
</main>
<script>
document.getElementById('gen').addEventListener('click',()=>{
  const a='ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789',b=new Uint32Array(18);crypto.getRandomValues(b);
  let p='';for(const x of b)p+=a[x%a.length];p=p.slice(0,6)+'-'+p.slice(6,12)+'-'+p.slice(12);
  document.getElementById('cnew').value=p;document.getElementById('cconfirm').value=p;document.getElementById('cnew').select();
});
</script>
</body></html>
