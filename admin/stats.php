<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/hits.php';
requireSuperAdmin();

// Human-readable country names for the top ~120 codes ipwho.is returns.
// Anything not on this list still renders — the raw code just shows through.
$countryNames = [
    'IN'=>'India','US'=>'United States','GB'=>'United Kingdom','AU'=>'Australia','CA'=>'Canada',
    'DE'=>'Germany','FR'=>'France','IT'=>'Italy','ES'=>'Spain','NL'=>'Netherlands','BE'=>'Belgium',
    'SE'=>'Sweden','NO'=>'Norway','FI'=>'Finland','DK'=>'Denmark','PL'=>'Poland','RU'=>'Russia',
    'UA'=>'Ukraine','CN'=>'China','JP'=>'Japan','KR'=>'South Korea','SG'=>'Singapore','MY'=>'Malaysia',
    'ID'=>'Indonesia','TH'=>'Thailand','VN'=>'Vietnam','PH'=>'Philippines','PK'=>'Pakistan',
    'BD'=>'Bangladesh','LK'=>'Sri Lanka','NP'=>'Nepal','BT'=>'Bhutan','MM'=>'Myanmar',
    'AE'=>'UAE','SA'=>'Saudi Arabia','QA'=>'Qatar','KW'=>'Kuwait','BH'=>'Bahrain','OM'=>'Oman',
    'IL'=>'Israel','TR'=>'Turkey','EG'=>'Egypt','ZA'=>'South Africa','NG'=>'Nigeria','KE'=>'Kenya',
    'ET'=>'Ethiopia','GH'=>'Ghana','TZ'=>'Tanzania','UG'=>'Uganda','MA'=>'Morocco','DZ'=>'Algeria',
    'BR'=>'Brazil','MX'=>'Mexico','AR'=>'Argentina','CL'=>'Chile','CO'=>'Colombia','PE'=>'Peru',
    'NZ'=>'New Zealand','IE'=>'Ireland','PT'=>'Portugal','GR'=>'Greece','CH'=>'Switzerland',
    'AT'=>'Austria','CZ'=>'Czechia','SK'=>'Slovakia','HU'=>'Hungary','RO'=>'Romania','BG'=>'Bulgaria',
    'HR'=>'Croatia','RS'=>'Serbia','SI'=>'Slovenia','EE'=>'Estonia','LV'=>'Latvia','LT'=>'Lithuania',
    'IS'=>'Iceland','LU'=>'Luxembourg','MC'=>'Monaco','MT'=>'Malta','CY'=>'Cyprus','HK'=>'Hong Kong',
    'TW'=>'Taiwan','MO'=>'Macao','LA'=>'Laos','KH'=>'Cambodia','MN'=>'Mongolia','KZ'=>'Kazakhstan',
    'UZ'=>'Uzbekistan','AF'=>'Afghanistan','IR'=>'Iran','IQ'=>'Iraq','JO'=>'Jordan','LB'=>'Lebanon',
    'SY'=>'Syria','YE'=>'Yemen','MV'=>'Maldives','FJ'=>'Fiji','PG'=>'Papua New Guinea',
];

$hits         = readHits();
$countryRows  = hitsCountryRows($hits);
$dailyRows    = hitsDailyRows($hits, 30);
$today        = date('Y-m-d');
$hitsToday    = (int)($hits['daily'][$today] ?? 0);
$hitsTotal    = (int)$hits['total'];
$countriesN   = count($countryRows);

$topRegions = $hits['regions'] ?? [];
arsort($topRegions);
$topRegions = array_slice($topRegions, 0, 10, true);

$pageTitle = 'Traffic';
$activeNav = 'more';
$showBack  = true;
$backUrl   = baseUrl('admin/more.php');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">Super admin</span>
  <h1 class="page-title">Login page traffic</h1>
  <p class="page-sub">Every open of the sign-in screen, plus which country and region it came from.</p>
</div>

<div class="stat-grid" style="margin-bottom:16px;">
  <div class="stat-card accent">
    <div class="stat-num"><?= number_format($hitsToday) ?></div>
    <div class="stat-label">Opens today</div>
  </div>
  <div class="stat-card">
    <div class="stat-num"><?= number_format($hitsTotal) ?></div>
    <div class="stat-label">Total opens</div>
  </div>
  <div class="stat-card">
    <div class="stat-num"><?= number_format($countriesN) ?></div>
    <div class="stat-label">Countries</div>
  </div>
</div>

<div class="section-title">Visitors by country</div>
<div class="card" style="padding:14px;">
  <?php if (!$countryRows): ?>
    <div class="empty-state">
      <div class="t">No country data yet</div>
      <p>Country counts appear as visitors open the login screen. First hits usually resolve within a minute.</p>
    </div>
  <?php else: ?>
    <div style="position:relative;height:260px;">
      <canvas id="countryPie"></canvas>
    </div>
    <div class="table-wrap" style="margin-top:14px;">
      <table class="report">
        <tr><th>Country</th><th style="text-align:right;">Opens</th><th style="text-align:right;">%</th></tr>
        <?php foreach ($countryRows as $row):
          $name = $countryNames[$row['code']] ?? $row['code'];
          $pct  = $hitsTotal > 0 ? round(($row['count'] / $hitsTotal) * 100, 1) : 0;
        ?>
          <tr>
            <td><?= e($name) ?> <span class="text-dim" style="font-size:11px;">(<?= e($row['code']) ?>)</span></td>
            <td style="text-align:right;"><?= number_format($row['count']) ?></td>
            <td style="text-align:right;"><?= $pct ?>%</td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="section-title">Last 30 days</div>
<div class="card" style="padding:14px;">
  <div style="position:relative;height:220px;">
    <canvas id="dailyBar"></canvas>
  </div>
</div>

<?php if ($topRegions): ?>
<div class="section-title">Top regions</div>
<div class="card" style="padding:6px 12px;">
  <?php foreach ($topRegions as $key => $count):
    [$cc, $region] = array_pad(explode(':', (string)$key, 2), 2, '');
    $cn = $countryNames[$cc] ?? $cc;
  ?>
    <div class="list-row" style="padding-left:14px;padding-right:14px;">
      <div class="main">
        <div class="title"><?= e($region) ?></div>
        <div class="sub"><?= e($cn) ?></div>
      </div>
      <span class="badge badge-neutral"><?= number_format($count) ?></span>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card" style="margin-top:16px;padding:12px 14px;font-size:12px;color:var(--text-dim);line-height:1.55;">
  <b style="color:var(--text);">About this data.</b>
  Counts are kept in <code>data/hits.json</code> — no database write happens on
  login. On Render's free tier the container filesystem resets on every
  redeploy, so counters may occasionally reset to zero. IP → country lookup
  uses ipwho.is (free, no key) and is best-effort: it can miss for VPN /
  proxy visitors.
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
  const countryData = <?= json_encode(array_map(fn($r) => [
      'name'  => $countryNames[$r['code']] ?? $r['code'],
      'code'  => $r['code'],
      'count' => $r['count'],
  ], $countryRows)) ?>;
  const dailyData = <?= json_encode($dailyRows) ?>;

  const palette = [
    '#cda238','#e6c467','#23b072','#4ea9ff','#a56cff','#e0484a',
    '#e3a83c','#3fbfae','#8b96f0','#f26f9b','#7dd87d','#6fb2ff',
    '#c9c67c','#b9855f','#f1a26a','#7ed6df','#f5cd79','#786fa6'
  ];

  const pieEl = document.getElementById('countryPie');
  if (pieEl && countryData.length) {
    new Chart(pieEl, {
      type: 'doughnut',
      data: {
        labels: countryData.map(d => d.name),
        datasets: [{
          data: countryData.map(d => d.count),
          backgroundColor: countryData.map((_, i) => palette[i % palette.length]),
          borderColor: '#15171f',
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'right',
            labels: { color: '#eef0f6', font: { size: 11 }, boxWidth: 12 }
          },
          tooltip: {
            callbacks: {
              label: (ctx) => `${ctx.label}: ${ctx.parsed} (${
                Math.round((ctx.parsed / countryData.reduce((s,d)=>s+d.count,0)) * 100)
              }%)`
            }
          }
        }
      }
    });
  }

  const barEl = document.getElementById('dailyBar');
  if (barEl) {
    new Chart(barEl, {
      type: 'bar',
      data: {
        labels: dailyData.map(d => d.date.slice(5)),
        datasets: [{
          label: 'Opens',
          data: dailyData.map(d => d.count),
          backgroundColor: '#cda238',
          borderRadius: 4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { ticks: { color: '#9aa1b8', font: { size: 10 } }, grid: { color: 'rgba(255,255,255,0.05)' } },
          y: { beginAtZero: true, ticks: { color: '#9aa1b8', precision: 0 }, grid: { color: 'rgba(255,255,255,0.05)' } }
        }
      }
    });
  }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
