<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/seo.php';
require_once '../includes/app-release.php';

$pageTitle = 'Android App';
$apkPath   = dirname(__DIR__) . '/downloads/' . APP_APK;
$hasApk    = is_file($apkPath);
$apkSize   = $hasApk ? round(filesize($apkPath) / 1048576, 1) : 0;
$apkDate   = $hasApk ? date('d M Y', filemtime($apkPath)) : '';

$seoOptions = [
    'title'       => 'Android App - Myanmar Muslim',
    'description' => 'Download the free Myanmar Muslim Android app: Islamic library, offline reading, prayer times, news and videos.',
    'url'         => SITE_URL . '/pages/app.php',
];

include '../includes/header.php';
?>

<div class="hero-section text-white py-12 px-4">
    <div class="max-w-4xl mx-auto text-center">
        <h1 class="text-3xl font-bold mb-2">
            <i class="fab fa-android mr-2" style="color: var(--color-gold)"></i>Myanmar Muslim App
        </h1>
        <p style="color: rgba(255,255,255,0.9)">စာအုပ်တွေကို ဖုန်းထဲသိမ်းပြီး အင်တာနက်မရှိလည်း ဖတ်နိုင်ပါတယ်</p>
        <p class="text-sm" style="color: rgba(255,255,255,0.7)">Save books to your phone and read them without internet</p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-4 py-10 space-y-6">

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <div class="rounded-xl shadow-sm p-6 text-center"
             style="background: var(--color-card); border: 1px solid var(--color-border)">
            <img src="<?= SITE_URL ?>/assets/icons/icon-192.png" alt="Myanmar Muslim app icon"
                 style="width: 96px; height: 96px; border-radius: 22px; margin: 0 auto 14px;">
            <h2 class="text-xl font-bold mb-1" style="color: var(--color-text)">Myanmar Muslim</h2>
            <?php if ($hasApk): ?>
            <p class="text-sm mb-5" style="color: var(--color-text-muted)">
                Version <?= clean(APP_VERSION) ?> · <?= $apkSize ?> MB · <?= clean($apkDate) ?>
            </p>
            <a href="<?= SITE_URL ?>/pages/get-app.php" class="btn-primary">
                <i class="fas fa-download mr-2"></i>Download App
            </a>
            <p class="text-xs mt-4" style="color: var(--color-text-muted)">
                Android 7.0 နှင့်အထက် / Works on Android 7.0 or newer
            </p>
            <?php else: ?>
            <p class="text-sm" style="color: var(--color-text-muted)">App download is coming soon, In sha Allah.</p>
            <?php endif; ?>
        </div>

        <div class="rounded-xl shadow-sm p-6 text-center"
             style="background: var(--color-card); border: 1px solid var(--color-border)">
            <img src="<?= SITE_URL ?>/assets/images/app-qr.png" alt="QR code to download the app"
                 style="width: 180px; height: 180px; margin: 0 auto 12px; background: #fff; padding: 6px; border-radius: 8px;">
            <p class="font-semibold text-sm" style="color: var(--color-text)">ဖုန်းကင်မရာနဲ့ စကင်ဖတ်ပါ</p>
            <p class="text-xs" style="color: var(--color-text-muted)">Scan with your phone's camera</p>
            <p class="text-xs mt-3 font-mono" style="color: var(--color-primary)">myanmarmuslim.org/app</p>
        </div>
    </div>

    <div class="rounded-xl shadow-sm p-6" style="background: var(--color-card); border: 1px solid var(--color-border)">
        <h3 class="font-bold mb-4" style="color: var(--color-text)">
            <i class="fas fa-circle-info mr-2" style="color: var(--color-gold)"></i>ထည့်သွင်းနည်း / How to install
        </h3>
        <ol class="space-y-4 text-sm" style="color: var(--color-text); line-height: 1.7; padding-left: 18px; list-style: decimal;">
            <li>အပေါ်က <strong>Download App</strong> ခလုတ်ကို နှိပ်ပါ။<br>
                <span style="color: var(--color-text-muted)">Tap Download App.</span></li>
            <li>ဒေါင်းလုဒ်ပြီးရင် ဖိုင်ကို ဖွင့်ပါ။ ဖုန်းက ဒီအရင်းအမြစ်ကနေ install လုပ်ခွင့် မေးရင် <strong>ခွင့်ပြုပါ</strong>။<br>
                <span style="color: var(--color-text-muted)">Open the file. If the phone asks, allow installs from this source.</span></li>
            <li>Play Protect က သတိပေးရင် <strong>More details</strong> ကိုနှိပ်ပြီး <strong>Install anyway</strong> ကို ရွေးပါ။ ဒီအက်ပ်ကို Play Store မှာ မတင်ရသေးလို့ ဒီသတိပေးချက် ပေါ်တာ ပုံမှန်ပါပဲ။<br>
                <span style="color: var(--color-text-muted)">If Play Protect warns you, tap More details, then Install anyway. This is normal for apps outside the Play Store.</span></li>
            <li><strong>Myanmar Muslim</strong> ကို ဖွင့်ပြီး သုံးနိုင်ပါပြီ။<br>
                <span style="color: var(--color-text-muted)">Open Myanmar Muslim and enjoy.</span></li>
        </ol>
        <p class="text-xs mt-4" style="color: var(--color-text-muted)">
            စာအုပ်အသစ်တွေကို အက်ပ်ထဲမှာ အလိုအလျောက် မြင်ရပါတယ်။ New books appear in the app automatically.
        </p>
    </div>

    <div class="rounded-xl shadow-sm p-5" style="background: var(--color-card); border: 1px solid var(--color-border)">
        <p class="text-sm" style="color: var(--color-text)">
            <i class="fab fa-apple mr-2"></i><strong>iPhone / iPad:</strong>
            Safari မှာ ဝက်ဘ်ဆိုက်ကိုဖွင့်ပြီး Share ခလုတ်ကနေ <strong>Add to Home Screen</strong> ကို ရွေးပါ။
        </p>
        <p class="text-xs mt-1" style="color: var(--color-text-muted)">
            Open this website in Safari, tap Share, then Add to Home Screen.
        </p>
    </div>

    <div class="rounded-xl shadow-sm p-6" style="background: var(--color-card); border: 1px solid var(--color-border)">
        <h3 class="font-bold mb-3" style="color: var(--color-text)">
            <i class="fas fa-shield-halved mr-2" style="color: var(--color-gold)"></i>ကိုယ်ရေးအချက်အလက် / Privacy
        </h3>
        <ul class="text-sm space-y-2" style="color: var(--color-text); line-height: 1.7; padding-left: 18px; list-style: disc;">
            <li>စာအုပ်သိမ်းတဲ့အခါ သင့်အီးမေးလ်ကို တစ်ကြိမ်မေးပါတယ်။ ဒေါင်းလုဒ်အရေအတွက် ရေတွက်ဖို့နဲ့ စာအုပ်အသစ်ထွက်ရင် အသိပေးဖို့ပဲ သုံးပါတယ်။ ဘယ်သူ့ကိုမှ မရောင်းပါ၊ မမျှဝေပါ။</li>
            <li>အက်ပ်ကို ဖုန်းဘယ်နှစ်လုံး သုံးသလဲ ရေတွက်ဖို့ ဖုန်းထဲမှာ ကျပန်းနံပါတ်တစ်ခု ဖန်တီးပါတယ်။ ဒီနံပါတ်က သင့်နာမည်၊ အီးမေးလ်၊ ဖုန်းနံပါတ်နဲ့ မဆက်စပ်ပါ။ အက်ပ်ဗားရှင်း၊ Android ဗားရှင်း၊ ဖုန်းအမှတ်တံဆိပ်နဲ့ ချိတ်ဆက်ထားတဲ့ နိုင်ငံကိုပါ မှတ်သားပါတယ်။ IP လိပ်စာကို သိမ်းမထားပါ။</li>
            <li>သိမ်းထားတဲ့ စာအုပ်တွေက သင့်ဖုန်းထဲမှာပဲ ရှိပါတယ်။ My Downloads မှာ အချိန်မရွေး ဖျက်နိုင်ပါတယ်။</li>
        </ul>
        <ul class="text-xs space-y-1 mt-4" style="color: var(--color-text-muted); line-height: 1.7; padding-left: 18px; list-style: disc;">
            <li>When you save a book, the app asks for your email once. We use it to count downloads and to tell you about new books. We do not sell or share it.</li>
            <li>To count how many phones use the app, it creates a random number on your phone. This number is not linked to your name, email or phone number. We also record the app version, Android version, phone brand and roughly which country the connection comes from. Your IP address is not stored.</li>
            <li>Books you save stay on your phone. You can remove them anytime in My Downloads.</li>
        </ul>
    </div>
</div>

<?php include '../includes/footer.php'; ?>