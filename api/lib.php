<?php
// Общая логика оплаты: Робокасса + выдача файлов из приватного бакета Yandex Object Storage.
// Ключи и пароли лежат только на хостинге в api/_private/config.php (не в репозитории).

declare(strict_types=1);

const PRIVATE_DIR = __DIR__ . '/_private';
const DATA_DIR    = PRIVATE_DIR . '/data';
const GUARD       = "<?php exit; ?>\n"; // файлы данных — .php, чтобы веб-сервер никогда не отдал их содержимое

// Каталог товаров. Цены и названия совпадают с assets/js/payments.js.
const PRODUCTS = [
  'catalog_collections' => [
    'name' => 'Каталоги готовых трендовых и базовых коллекций', 'price' => 390, 'object' => 'intellectual_activity',
    'files' => [
      ['key' => 'katalog-1.pdf', 'title' => 'Каталог 1', 'size' => '9 МБ'],
      ['key' => 'katalog-2.pdf', 'title' => 'Каталог 2', 'size' => '32 МБ'],
      ['key' => 'katalog-3.pdf', 'title' => 'Каталог 3', 'size' => '32 МБ'],
      ['key' => 'lookbook.pdf',  'title' => 'Lookbook', 'size' => '75 МБ'],
      // добавлены 15.11.2026
      ['key' => 'katalog-palto-i-kurtki.pdf', 'title' => 'Пальто и куртки 2026/27', 'size' => '17 МБ'],
      ['key' => 'katalog-verhnyaya-odezhda-vesna.pdf', 'title' => 'Женская верхняя одежда, весна 2026/2027', 'size' => '4 МБ'],
      ['key' => 'katalog-zamshevye-kozhanye-yubki.pdf', 'title' => 'Замшевые и кожаные юбки 2026/27', 'size' => '3 МБ'],
      ['key' => 'katalog-brillianty.pdf', 'title' => 'Выращенные бриллианты', 'size' => '5 МБ'],
    ],
  ],
  // 27.11.2026: каталоги по направлениям, страница /katalogi/ (390 ₽ за направление)
  'catalog_diamonds' => [
    'name' => 'Каталоги: лабораторные бриллианты', 'price' => 390, 'object' => 'intellectual_activity',
    'files' => [
      ['key' => 'katalog-brillianty.pdf', 'title' => 'Lab-Grown Diamond Catalog', 'size' => '5 МБ'],
    ],
  ],
  'catalog_clothes' => [
    'name' => 'Каталоги: одежда', 'price' => 390, 'object' => 'intellectual_activity',
    'files' => [
      ['key' => 'katalog-1.pdf', 'title' => 'Каталог 1', 'size' => '9 МБ'],
      ['key' => 'katalog-2.pdf', 'title' => 'Каталог 2', 'size' => '32 МБ'],
      ['key' => 'katalog-3.pdf', 'title' => 'Каталог 3', 'size' => '32 МБ'],
      ['key' => 'lookbook.pdf', 'title' => 'Lookbook', 'size' => '75 МБ'],
      ['key' => 'katalog-palto-i-kurtki.pdf', 'title' => 'Пальто и куртки 2026/27', 'size' => '17 МБ'],
      ['key' => 'katalog-verhnyaya-odezhda-vesna.pdf', 'title' => 'Женская верхняя одежда, весна 2026/2027', 'size' => '4 МБ'],
      ['key' => 'katalog-zamshevye-kozhanye-yubki.pdf', 'title' => 'Замшевые и кожаные юбки 2026/27', 'size' => '3 МБ'],
      ['key' => 'Catalog_Tennis_Dresses_Skirts.pdf', 'title' => 'Catalog Tennis Dresses Skirts', 'size' => '3 МБ'],
      ['key' => 'Catalog_Sports_Collection_2026.pdf', 'title' => 'Catalog Sports Collection 2026', 'size' => '8 МБ'],
      ['key' => 'Collection_2027.pdf', 'title' => 'Collection 2027', 'size' => '10 МБ'],
      ['key' => '27SS_Sample_Collection.pdf', 'title' => '27SS Sample Collection', 'size' => '8 МБ'],
      ['key' => 'Autumn_Collection_2026.pdf', 'title' => 'Autumn Collection 2026', 'size' => '5 МБ'],
      ['key' => 'Down_Jackets_Catalog_2026.pdf', 'title' => 'Down Jackets Catalog 2026', 'size' => '2 МБ'],
      ['key' => 'Down_Jackets_Collection_2026.pdf', 'title' => 'Down Jackets Collection 2026', 'size' => '1 МБ'],
      ['key' => 'Winter_Collection_2026.pdf', 'title' => 'Winter Collection 2026', 'size' => '4 МБ'],
      ['key' => 'Catalog_Womens_Collection.pdf', 'title' => 'Catalog Womens Collection', 'size' => '4 МБ'],
    ],
  ],
  'catalog_furniture' => [
    'name' => 'Каталоги: мебель и декор', 'price' => 390, 'object' => 'intellectual_activity',
    'files' => [
      ['key' => 'Sofa_Catalogue_2026.pdf', 'title' => 'Sofa Catalogue 2026', 'size' => '5 МБ'],
      ['key' => '3D_Mix_Media_Wall_Art_Catalog_2026.pdf', 'title' => '3D Mix Media Wall Art Catalog 2026', 'size' => '9 МБ'],
      ['key' => 'Furniture_Catalog_2026-03_Joy.pdf', 'title' => 'Furniture Catalog 2026-03 Joy', 'size' => '11 МБ'],
      ['key' => 'Furniture_Product_Album_2026.pdf', 'title' => 'Furniture Product Album 2026', 'size' => '13 МБ'],
      ['key' => 'Mattress_and_Bed_Catalog.pdf', 'title' => 'Mattress and Bed Catalog', 'size' => '5 МБ'],
    ],
  ],
  'factory_check_9' => [
    'name' => '9 шагов проверки фабрики', 'price' => 490, 'object' => 'intellectual_activity',
    'files' => [['key' => 'guide-9-shagov-proverki-fabriki.pdf', 'title' => '9 шагов проверки фабрики', 'size' => '3 МБ']],
  ],
  'brand_china_7' => [
    'name' => 'Как запустить свой бренд через Китай', 'price' => 490, 'object' => 'intellectual_activity',
    'files' => [['key' => 'guide-zapusk-brenda-7-shagov.pdf', 'title' => 'Как запустить свой бренд через Китай', 'size' => '3 МБ']],
  ],
  'guangzhou_markets' => [
    'name' => 'Список рынков Гуанчжоу с адресами', 'price' => 490, 'object' => 'intellectual_activity',
    'files' => [['key' => 'guide-rynki-guanchzhou.pdf', 'title' => 'Рынки Гуанчжоу', 'size' => '2 МБ']],
  ],
  'personal-consultation' => [
    'name' => 'Личная консультация с Лианой Гини', 'price' => 15000, 'object' => 'service',
    'files' => [],
  ],
  // 27.11.2026, макет Кати: консультация «Как открыть и вести компанию в Китае»
  'company-consultation' => [
    'name' => 'Консультация: как открыть и вести компанию в Китае', 'price' => 20000, 'object' => 'service',
    'files' => [],
  ],
];

// ---------- язык: заказ с lianagini.com ведём на английском ----------

function lang(?string $set = null): string {
  static $l = null;
  if ($set !== null) $l = $set;
  if ($l === null) $l = preg_match('/(^|\.)lianagini\.com$/i', explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]) ? 'en' : 'ru';
  return $l;
}

function t(string $ru): string {
  static $en = null;
  if (lang() !== 'en') return $ru;
  if ($en === null) { $f = __DIR__ . '/_en.php'; $en = is_file($f) ? require $f : []; }
  return $en[$ru] ?? $ru;
}

function site_url(): string { return lang() === 'en' ? 'https://lianagini.com' : rtrim(cfg()['site'], '/'); }

function cfg(): array {
  static $c = null;
  if ($c === null) {
    $f = PRIVATE_DIR . '/config.php';
    if (!is_file($f)) { http_response_code(503); exit('Оплата временно недоступна.'); }
    $c = require $f;
  }
  return $c;
}

function rk(string $k) {
  $r = cfg()['robokassa'];
  if ($k === 'pass1' || $k === 'pass2') return !empty($r['test']) ? $r['test_' . $k] : $r[$k];
  return $r[$k] ?? null;
}

function rk_hash(string $s): string {
  $algo = strtolower((string)(rk('hash') ?: 'md5'));
  return strtoupper(hash($algo, $s));
}

// ---------- хранилище заказов ----------

function data_dir(): string {
  if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0700, true);
  return DATA_DIR;
}

function next_order_id(): int {
  $f = data_dir() . '/counter.php';
  $h = fopen($f, 'c+');
  flock($h, LOCK_EX);
  $raw = stream_get_contents($h);
  $n = (int)trim(str_replace(GUARD, '', (string)$raw));
  $n = $n > 0 ? $n + 1 : 1001;
  ftruncate($h, 0); rewind($h);
  fwrite($h, GUARD . $n);
  flock($h, LOCK_UN); fclose($h);
  return $n;
}

function order_path(int $id): string { return data_dir() . '/order-' . $id . '.php'; }

function order_load(int $id): ?array {
  $f = order_path($id);
  if ($id <= 0 || !is_file($f)) return null;
  $j = json_decode(substr((string)file_get_contents($f), strlen(GUARD)), true);
  return is_array($j) ? $j : null;
}

function order_save(array $o): void {
  file_put_contents(order_path((int)$o['id']), GUARD . json_encode($o, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

// ---------- Робокасса ----------

function receipt_json(array $p): string {
  return json_encode([
    'sno'   => rk('sno') ?: 'usn_income',
    'items' => [[
      'name'           => mb_substr($p['name'], 0, 128),
      'quantity'       => 1,
      'sum'            => $p['price'],
      'payment_method' => 'full_payment',
      'payment_object' => $p['object'],
      'tax'            => 'none',
    ]],
  ], JSON_UNESCAPED_UNICODE);
}

function payment_url(array $o): string {
  $p = PRODUCTS[$o['product']];
  $sum = number_format((float)$p['price'], 2, '.', '');
  $login = rk('login');
  $parts = [$login, $sum, (string)$o['id']];
  $q = [
    'MerchantLogin' => $login,
    'OutSum'        => $sum,
    'InvId'         => $o['id'],
    'Description'   => mb_substr(t($p['name']), 0, 100), // покупателю с .com название на английском; в чеке остаётся русское
    'Culture'       => lang() === 'en' ? 'en' : 'ru',
    'Encoding'      => 'utf-8',
  ];
  if (rk('receipt')) {
    $receipt = urlencode(receipt_json($p)); // в подписи — один раз закодированный чек
    $parts[] = $receipt;
    $q['Receipt'] = $receipt;               // http_build_query закодирует второй раз, как требует Робокасса
  }
  $parts[] = rk('pass1');
  $q['SignatureValue'] = rk_hash(implode(':', $parts));
  if (!empty($o['email'])) $q['Email'] = $o['email']; // подставится на странице оплаты, туда же уйдёт чек
  if (rk('test')) $q['IsTest'] = 1;
  return 'https://auth.robokassa.ru/Merchant/Index.aspx?' . http_build_query($q);
}

function sig_ok(string $sum, string $inv, string $sig, string $pass): bool {
  return hash_equals(rk_hash($sum . ':' . $inv . ':' . $pass), strtoupper(trim($sig)));
}

// ---------- выдача файлов ----------

function access_url(array $o): string {
  return site_url() . '/api/access.php?o=' . $o['id'] . '&t=' . $o['token'];
}

function access_check(): array {
  $id = (int)($_GET['o'] ?? 0);
  $t  = (string)($_GET['t'] ?? '');
  $o  = order_load($id);
  if ($o && !empty($o['lang'])) lang($o['lang']);
  if (!$o || empty($o['token']) || !hash_equals($o['token'], $t)) page(t('Ссылка недействительна'), '<p>' . t('Проверьте ссылку из письма или напишите нам.') . '</p>', 404);
  if (($o['status'] ?? '') !== 'paid') page(t('Оплата ещё не подтверждена'), '<p>' . t('Обновите страницу через минуту.') . '</p>', 402);
  return $o;
}

function access_expired(array $o): bool {
  return time() > (int)$o['paid_at'] + 86400 * (int)(cfg()['access_days'] ?? 30);
}

// Подписанная ссылка AWS SigV4 (Yandex Object Storage совместим с S3), живёт $ttl секунд.
function presign(string $key, string $downloadName, int $ttl = 600, ?int $ts = null): string {
  $s = cfg()['storage'];
  $host = $s['endpoint'];
  $region = $s['region'] ?? 'ru-central1';
  $now = gmdate('Ymd\THis\Z', $ts ?? time());
  $day = substr($now, 0, 8);
  $scope = "$day/$region/s3/aws4_request";
  $path = '/' . $s['bucket'] . '/' . implode('/', array_map('rawurlencode', explode('/', $key)));
  $params = [
    'X-Amz-Algorithm'  => 'AWS4-HMAC-SHA256',
    'X-Amz-Credential' => $s['key_id'] . '/' . $scope,
    'X-Amz-Date'       => $now,
    'X-Amz-Expires'    => (string)$ttl,
    'X-Amz-SignedHeaders' => 'host',
    'response-content-disposition' => "attachment; filename=\"download.pdf\"; filename*=UTF-8''" . rawurlencode($downloadName),
  ];
  ksort($params);
  $qs = implode('&', array_map(fn($k, $v) => rawurlencode($k) . '=' . rawurlencode($v), array_keys($params), $params));
  $canonical = "GET\n$path\n$qs\nhost:$host\n\nhost\nUNSIGNED-PAYLOAD";
  $toSign = "AWS4-HMAC-SHA256\n$now\n$scope\n" . hash('sha256', $canonical);
  $k = hash_hmac('sha256', $day, 'AWS4' . $s['secret'], true);
  $k = hash_hmac('sha256', $region, $k, true);
  $k = hash_hmac('sha256', 's3', $k, true);
  $k = hash_hmac('sha256', 'aws4_request', $k, true);
  $sig = hash_hmac('sha256', $toSign, $k);
  return "https://$host$path?$qs&X-Amz-Signature=$sig";
}

// ---------- письма ----------

function send_mail(string $to, string $subject, string $text, string $replyTo = ''): bool {
  if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
  $from = cfg()['mail_from'] ?? 'no-reply@lianagini.ru';
  $headers = "From: LIANA GINI <$from>\r\n" . ($replyTo !== '' ? "Reply-To: $replyTo\r\n" : '') . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
  return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $text, $headers, '-f' . $from);
}

// Не больше $max запросов с одного адреса за $window секунд. IP хранится только в виде хеша.
function rate_ok(string $name, int $max, int $window): bool {
  $h = @fopen(data_dir() . '/rate-' . $name . '.php', 'c+');
  if (!$h) return true;
  flock($h, LOCK_EX);
  $all = json_decode(str_replace(GUARD, '', (string)stream_get_contents($h)), true) ?: [];
  $now = time();
  $all = array_filter(array_map(fn($hits) => array_values(array_filter($hits, fn($t) => $t > $now - $window)), $all));
  $id = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '') . cfg()['site']);
  $ok = count($all[$id] ?? []) < $max;
  if ($ok) $all[$id][] = $now;
  ftruncate($h, 0); rewind($h);
  fwrite($h, GUARD . json_encode($all));
  flock($h, LOCK_UN); fclose($h);
  return $ok;
}

// ---------- страница в стиле сайта ----------

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function page(string $title, string $body, int $code = 200, string $head = ''): void {
  http_response_code($code);
  header('Content-Type: text/html; charset=utf-8');
  header('Cache-Control: no-store');
  header('X-Robots-Tag: noindex');
  echo '<!doctype html><html lang="' . lang() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    . '<meta name="robots" content="noindex"><title>' . h($title) . ' — LIANA GINI</title>' . $head
    . '<link href="/assets/fonts/fonts.css" rel="stylesheet">'
    . '<style>body{margin:0;background:#F2EFE8;color:#181715;font-family:Manrope,system-ui,sans-serif;line-height:1.5}'
    . '.w{max-width:620px;margin:0 auto;padding:56px 20px 72px}.logo{font-weight:700;letter-spacing:3px;font-size:14px;color:#181715;text-decoration:none}'
    . 'h1{font-size:30px;line-height:1.15;text-transform:uppercase;margin:40px 0 16px;letter-spacing:.3px}p{font-size:16px;margin:0 0 14px}'
    . '.f{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:18px 0;border-bottom:1px solid rgba(24,23,21,.15)}'
    . '.f span{font-weight:600}.f small{display:block;font-weight:400;opacity:.55;font-size:13px}.btn{display:inline-block;background:#541F2B;color:#F2EFE8;text-decoration:none;font-weight:700;font-size:13px;letter-spacing:.5px;text-transform:uppercase;padding:12px 18px;white-space:nowrap}'
    . '.btn:hover{background:#181715}.note{opacity:.65;font-size:14px;margin-top:22px}a{color:#541F2B}</style></head><body><div class="w">'
    . '<a class="logo" href="' . (lang() === 'en' ? site_url() . '/' : '/') . '">LIANA GINI</a><h1>' . h($title) . '</h1>' . $body . '</div></body></html>';
  exit;
}

// Цель Метрики на служебной странице после оплаты: баннер cookie решает, загружена ли Метрика
// (только lianagini.ru и только с согласия); одна цель на заказ.
function goal_head(string $goal, $orderId): string {
  if (lang() === 'en') return '';
  return '<script src="/assets/js/cookie-banner.js?v=3" defer></script>'
    . '<script>document.addEventListener("DOMContentLoaded",function(){window.lgGoalOnce&&window.lgGoalOnce('
    . json_encode($goal) . ',' . json_encode((string)$orderId) . ')});</script>';
}
