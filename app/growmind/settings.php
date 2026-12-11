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
    if (mb_strlen($new) < GM_MIN_PASSWORD) throw new InvalidArgumentException('كلمة المرور لازم تكون '.GM_MIN_PASSWORD.' حرفًا على الأقل.');
    if ($new !== $confirm) throw new InvalidArgumentException('كلمتا المرور غير متطابقتين.');
    $other = $role === 'studio' ? 'client' : 'studio';
    if (gm_password_matches($other, $new)) throw new InvalidArgumentException('لازم تختلف كلمة مرور الاستوديو عن كلمة مرور العميل.');
    return $new;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($csrf === '' || !hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) throw new InvalidArgumentException('انتهت صلاحية الصفحة. حدّثها وحاول مرة أخرى.');
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'lock') {
            gm_setting_set('client_locked', '1'); gm_stamp('client_locked');
            $notice = 'تم إيقاف وصول العميل. أي جلسة مفتوحة له خرجت الآن.';
        } elseif ($action === 'unlock') {
            gm_setting_set('client_locked', null); gm_stamp('client_unlocked');
            $notice = 'تم فتح وصول العميل.';
        } elseif ($action === 'client_password') {
            gm_setting_set('client_hash', password_hash(gm_new_password('client'), PASSWORD_DEFAULT)); gm_stamp('client_password');
            $notice = 'تم تغيير كلمة مرور العميل. أرسلها له بنفسك؛ الجلسات القديمة خرجت.';
        } elseif ($action === 'client_reset') {
            gm_setting_set('client_hash', null); gm_stamp('client_password');
            $notice = 'رجعت كلمة مرور العميل إلى كلمة مرور السيرفر.';
        } elseif ($action === 'studio_password') {
            $current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
            if (!gm_password_matches('studio', $current)) { usleep(500000); throw new InvalidArgumentException('كلمة مرور الاستوديو الحالية غير صحيحة.'); }
            gm_setting_set('studio_hash', password_hash(gm_new_password('studio'), PASSWORD_DEFAULT)); gm_stamp('studio_password');
            $_SESSION['key'] = gm_credentials()['studio']['id']; // keep this session; every other studio session signs out
            $notice = 'تم تغيير كلمة مرور الاستوديو. باقي جلسات الاستوديو خرجت.';
        } else {
            throw new InvalidArgumentException('إجراء غير معروف.');
        }
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = 'تعذّر الحفظ على السيرفر. لم يتغير شيء.';
    }
}

$s = gm_settings(true);
$locked = gm_client_locked();
$clientSource = ($s['client_hash'] ?? '') !== '' ? 'مُعدّلة من هذه الصفحة' : (gm_credentials()['client'] ? 'كلمة مرور السيرفر' : 'غير مضبوطة');
$studioSource = ($s['studio_hash'] ?? '') !== '' ? 'مُعدّلة من هذه الصفحة' : 'كلمة مرور السيرفر';
function stamp(array $s, string $what): string {
    return isset($s[$what.'_at']) ? htmlspecialchars($s[$what.'_at'].(($s[$what.'_by'] ?? '') !== '' ? ' · '.$s[$what.'_by'] : '')) : '—';
}
$h = fn($v) => htmlspecialchars((string)$v);
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>GrowMind | كلمات المرور ووصول العميل</title><?=gm_brand_head()?>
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
<header><h1>كلمات المرور ووصول العميل</h1><nav><a href="./">رجوع للاستوديو</a><a href="review.php">ملاحظات العميل</a><a href="./?logout=1">خروج</a></nav></header>
<main>
<?php if ($notice) { ?><p class="msg ok" role="status"><?=$h($notice)?></p><?php } ?>
<?php if ($error) { ?><p class="msg bad" role="alert"><?=$h($error)?></p><?php } ?>

<section class="box" id="access">
  <h2>وصول العميل</h2>
  <p>الحالة: <span class="state <?=$locked ? 'off' : 'on'?>"><?=$locked ? 'موقوف' : 'مفتوح'?></span></p>
  <p><small>الإيقاف يُخرج العميل فورًا ويمنعه من الدخول حتى تفتحه. ملاحظاته المحفوظة تبقى كما هي. آخر إيقاف: <?=stamp($s,'client_locked')?> · آخر فتح: <?=stamp($s,'client_unlocked')?></small></p>
  <form method="post"><input type="hidden" name="csrf" value="<?=$h($csrf)?>">
    <?php if ($locked) { ?><button name="action" value="unlock">فتح وصول العميل</button>
    <?php } else { ?><button class="danger" name="action" value="lock" onclick="return confirm('إيقاف وصول العميل الآن؟')">إيقاف وصول العميل</button><?php } ?>
  </form>
</section>

<section class="box" id="client">
  <h2>كلمة مرور العميل</h2>
  <p><small>المصدر الحالي: <?=$h($clientSource)?> · آخر تغيير: <?=stamp($s,'client_password')?></small></p>
  <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?=$h($csrf)?>"><input type="hidden" name="action" value="client_password">
    <div class="row">
      <div><label for="cnew">كلمة المرور الجديدة (<?=GM_MIN_PASSWORD?> حرفًا على الأقل)</label><input id="cnew" name="new" type="text" minlength="<?=GM_MIN_PASSWORD?>" required autocomplete="off" spellcheck="false" dir="ltr"></div>
      <div><label for="cconfirm">تأكيدها</label><input id="cconfirm" name="confirm" type="text" minlength="<?=GM_MIN_PASSWORD?>" required autocomplete="off" spellcheck="false" dir="ltr"></div>
    </div>
    <button type="button" class="ghost" id="gen">توليد كلمة مرور قوية</button>
    <button>حفظ كلمة مرور العميل</button>
  </form>
  <?php if (($s['client_hash'] ?? '') !== '') { ?>
  <form method="post"><input type="hidden" name="csrf" value="<?=$h($csrf)?>"><button class="ghost" name="action" value="client_reset" onclick="return confirm('الرجوع لكلمة مرور السيرفر؟')">الرجوع لكلمة مرور السيرفر</button></form>
  <?php } ?>
  <p><small>الكلمة الجديدة لا تُعرض مرة أخرى بعد الحفظ؛ انسخها وأرسلها للعميل قبل الحفظ.</small></p>
</section>

<section class="box" id="studio">
  <h2>كلمة مرور الاستوديو</h2>
  <p><small>المصدر الحالي: <?=$h($studioSource)?> · آخر تغيير: <?=stamp($s,'studio_password')?></small></p>
  <form method="post"><input type="hidden" name="csrf" value="<?=$h($csrf)?>"><input type="hidden" name="action" value="studio_password">
    <label for="scur">كلمة المرور الحالية</label><input id="scur" name="current" type="password" required autocomplete="current-password">
    <div class="row">
      <div><label for="snew">الجديدة (<?=GM_MIN_PASSWORD?> حرفًا على الأقل)</label><input id="snew" name="new" type="password" minlength="<?=GM_MIN_PASSWORD?>" required autocomplete="new-password"></div>
      <div><label for="sconfirm">تأكيدها</label><input id="sconfirm" name="confirm" type="password" minlength="<?=GM_MIN_PASSWORD?>" required autocomplete="new-password"></div>
    </div>
    <button>حفظ كلمة مرور الاستوديو</button>
  </form>
  <p><small>لو نسيتها: كلمة مرور السيرفر القديمة لا تعمل بعد التغيير. الاسترجاع يتم من السيرفر بحذف الإعداد <code>studio_hash</code>.</small></p>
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
