<?php
if (isset($_GET['favicon'])) {
    header('Content-Type: image/svg+xml; charset=UTF-8');
    header('Cache-Control: public, max-age=604800');
    echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><defs><linearGradient id="bg" x1="3" y1="2" x2="29" y2="30" gradientUnits="userSpaceOnUse"><stop stop-color="#60a5fa"/><stop offset="1" stop-color="#2563eb"/></linearGradient></defs><rect width="32" height="32" rx="8" fill="url(#bg)"/><g transform="translate(4 4)"><path fill="#fff" d="M10 21c-3.771 0-5.657 0-6.828-1.172S2 16.771 2 13v-.25h20V13c0 1.12 0 2.073-.03 2.89l-.015-.01c-.479-1.352-1.728-2.38-3.288-2.38c-1.512 0-2.728.96-3.239 2.25H13.5a.75.75 0 0 0 0 1.5h.857a3.16 3.16 0 0 0-.857 2.162c0 .567.154 1.115.43 1.588H10Zm0-18h4c3.771 0 5.657 0 6.828 1.172S22 7.229 22 11v.25H2V11c0-3.771 0-5.657 1.172-6.828S6.229 3 10 3" opacity=".55"/><path fill="#fff" d="M20.654 16.88C20.543 15.823 19.696 15 18.667 15c-.845 0-1.568.555-1.861 1.34a2.22 2.22 0 0 0-.015 1.513a1.46 1.46 0 0 0-1.4.49A1.63 1.63 0 0 0 15 19.412C15 20.289 15.672 21 16.5 21H20c1.105 0 2-.948 2-2.118c0-.927-.562-1.714-1.346-2.001ZM12.75 7.5a.75.75 0 0 1 .75-.75H18a.75.75 0 0 1 0 1.5h-4.5a.75.75 0 0 1-.75-.75ZM6 18.25a.75.75 0 0 1-.75-.75v-2a.75.75 0 0 1 1.5 0v2a.75.75 0 0 1-.75.75Zm0-9a.75.75 0 0 1-.75-.75v-2a.75.75 0 0 1 1.5 0v2a.75.75 0 0 1-.75.75Zm3 9a.75.75 0 0 1-.75-.75v-2a.75.75 0 0 1 1.5 0v2a.75.75 0 0 1-.75.75Zm0-9a.75.75 0 0 1-.75-.75v-2a.75.75 0 0 1 1.5 0v2a.75.75 0 0 1-.75.75Z"/><path fill="#fff" d="M22 12.75H2v-1.5h20z"/></g></svg>';
    exit;
}

function formatBytes(float $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $index = $bytes > 0 ? min(4, (int) floor(log($bytes, 1024))) : 0;
    return number_format($bytes / (1024 ** $index), 1) . ' ' . $units[$index];
}

function percentage(float $used, float $total): float
{
    return $total > 0 ? round(min(100, max(0, $used / $total * 100)), 1) : 0;
}

function getSystemMetrics(string $root): array
{
    $diskTotal = (float) @disk_total_space($root);
    $diskFree = (float) @disk_free_space($root);
    $diskUsed = max(0, $diskTotal - $diskFree);
    $system = [];

    if (function_exists('shell_exec')) {
        $command = 'powershell -NoProfile -Command "$o=Get-CimInstance Win32_OperatingSystem;$c=Get-CimInstance Win32_Processor|Select-Object -First 1;[pscustomobject]@{ram=[double]$o.TotalVisibleMemorySize*1KB;free=[double]$o.FreePhysicalMemory*1KB;cpu=$c.LoadPercentage;name=$c.Name;cores=$c.NumberOfCores;threads=$c.NumberOfLogicalProcessors;os=$o.Caption;boot=$o.LastBootUpTime.ToString(\'o\')}|ConvertTo-Json -Compress" 2>NUL';
        $raw = @shell_exec($command);
        $system = is_string($raw) ? (json_decode(trim($raw), true) ?: []) : [];
    }

    $ramTotal = (float) ($system['ram'] ?? 0);
    $ramFree = (float) ($system['free'] ?? 0);
    $ramUsed = max(0, $ramTotal - $ramFree);
    $bootTime = isset($system['boot']) ? strtotime((string) $system['boot']) : false;
    $uptimeSeconds = $bootTime ? max(0, time() - $bootTime) : 0;
    $days = intdiv($uptimeSeconds, 86400);
    $hours = intdiv($uptimeSeconds % 86400, 3600);
    $minutes = intdiv($uptimeSeconds % 3600, 60);

    return [
        'cpu' => round((float) ($system['cpu'] ?? 0), 1),
        'ram' => percentage($ramUsed, $ramTotal),
        'ram_used' => $ramTotal ? formatBytes($ramUsed) : 'N/A',
        'ram_total' => $ramTotal ? formatBytes($ramTotal) : 'N/A',
        'disk' => percentage($diskUsed, $diskTotal),
        'disk_used' => formatBytes($diskUsed),
        'disk_free' => formatBytes($diskFree),
        'uptime' => $bootTime ? ($days ? $days . 'd ' : '') . $hours . 'h ' . $minutes . 'm ' . ($uptimeSeconds % 60) . 's' : 'N/A',
        'uptime_seconds' => $bootTime ? $uptimeSeconds : null,
        'os' => $system['os'] ?? PHP_OS_FAMILY,
        'processor' => $system['name'] ?? 'Unavailable',
        'cores' => $system['cores'] ?? '-',
        'threads' => $system['threads'] ?? '-',
        'updated_at' => date('H:i:s')
    ];
}

function projectMeta(string $path): array
{
    if (is_file($path . '/artisan')) return ['Laravel', 'logos:laravel'];
    if (is_file($path . '/wp-config.php')) return ['WordPress', 'logos:wordpress-icon'];
    if (is_file($path . '/package.json')) return ['Node.js', 'logos:nodejs-icon'];
    if (is_file($path . '/composer.json')) return ['Composer', 'logos:composer'];
    if (is_file($path . '/index.php')) return ['PHP', 'logos:php'];
    if (is_file($path . '/index.html')) return ['Static', 'solar:code-square-bold-duotone'];
    return ['Project', 'solar:folder-with-files-bold-duotone'];
}

$root = __DIR__;

if (isset($_GET['metrics'])) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode(getSystemMetrics($root), JSON_UNESCAPED_SLASHES);
    exit;
}

$metrics = getSystemMetrics($root);
$projects = [];

foreach (@scandir($root) ?: [] as $name) {
    $path = $root . DIRECTORY_SEPARATOR . $name;
    if ($name === '.' || $name === '..' || str_starts_with($name, '.') || !is_dir($path) || in_array($name, ['vendor', 'node_modules'], true)) continue;
    [$type, $icon] = projectMeta($path);
    $projects[] = [
        'name' => $name,
        'type' => $type,
        'icon' => $icon,
        'modified' => (int) (@filemtime($path) ?: 0)
    ];
}

usort($projects, static fn(array $a, array $b): int => $b['modified'] <=> $a['modified']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>YukiLabs - Laragon Dashboard</title><link rel="icon" type="image/svg+xml" href="?favicon=1"><script>try{if(localStorage.getItem('laragon-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.iconify.design/3/3.1.1/iconify.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { poppins: ['Poppins', 'sans-serif'] },
                    colors: {
                        canvas: '#f7f9fc',
                        blue: { 50: '#eef6ff', 500: '#3784f6', 600: '#256fe5' },
                        orange: { 50: '#fff6ed', 500: '#f78a32' }
                    }
                }
            }
        }
    </script>
    <style>
        *{scrollbar-width:none;-ms-overflow-style:none}*::-webkit-scrollbar{display:none;width:0;height:0}html{scroll-behavior:smooth}body{position:relative;background:radial-gradient(circle at 5% 0,rgba(55,132,246,.13),transparent 25rem),radial-gradient(circle at 95% 2%,rgba(247,138,50,.13),transparent 23rem),#f5f8fc;overflow-x:hidden}.background-art{position:fixed;inset:0;z-index:-1;pointer-events:none;overflow:hidden}.background-art:before{content:"";position:absolute;inset:0;background-image:radial-gradient(rgba(55,132,246,.28) 1.2px,transparent 1.2px);background-size:24px 24px;mask-image:linear-gradient(135deg,black 0%,rgba(0,0,0,.75) 30%,transparent 62%);opacity:.58}.background-art:after{content:"";position:absolute;width:720px;height:180px;left:50%;top:38%;transform:translateX(-50%) rotate(-12deg);border-radius:50%;background:linear-gradient(90deg,transparent,rgba(55,132,246,.075),rgba(247,138,50,.065),transparent);filter:blur(12px)}.shape{position:absolute;border-radius:999px;filter:blur(.2px)}.shape-blue{width:360px;height:360px;top:28%;left:-190px;border:70px solid rgba(55,132,246,.105)}.shape-orange{width:260px;height:260px;right:-110px;top:52%;border:55px solid rgba(247,138,50,.11)}.beam{position:absolute;width:540px;height:1px;right:-80px;top:32%;background:linear-gradient(90deg,transparent,rgba(55,132,246,.3),transparent);transform:rotate(-20deg);box-shadow:0 0 16px rgba(55,132,246,.12)}.soft-shadow{box-shadow:0 12px 40px rgba(28,53,88,.07)}.metric-card,.panel-card,.uptime-card{position:relative;overflow:hidden}.metric-card{isolation:isolate;transition:transform .38s cubic-bezier(.16,1,.3,1),box-shadow .38s ease,background-color .38s ease}.metric-card>*{position:relative;z-index:1}.metric-card:hover{transform:translateY(-6px) scale(1.012);box-shadow:0 20px 45px rgba(28,53,88,.13)}.metric-card:active{transform:translateY(-2px) scale(.995)}.metric-card:after{transition:transform .55s cubic-bezier(.16,1,.3,1),opacity .4s ease}.metric-card:hover:after{transform:scale(1.65) translate(-5px,5px);opacity:1}.metric-card [data-icon]{transition:transform .4s cubic-bezier(.16,1,.3,1),filter .35s ease}.metric-card:hover [data-icon]{transform:rotate(-7deg) scale(1.15);filter:drop-shadow(0 4px 5px var(--wash))}.metric-card .metric-track{transition:transform .35s ease}.metric-card:hover .metric-track{transform:scaleX(1.01)}.metric-card .metric-track>div{position:relative;transition:width .7s ease,filter .35s ease}.metric-card:hover .metric-track>div{filter:drop-shadow(0 0 4px var(--accent))}.panel-card,.uptime-card{transition:transform .35s cubic-bezier(.16,1,.3,1),box-shadow .35s ease}.panel-card:hover,.uptime-card:hover{transform:translateY(-3px);box-shadow:0 17px 42px rgba(28,53,88,.1)}.metric-card:before{content:"";position:absolute;left:0;top:16px;width:3px;height:28px;border-radius:0 4px 4px 0;background:var(--accent);transform:translateZ(0)}.metric-card:after{content:"";position:absolute;width:70px;height:70px;right:-28px;top:-35px;border-radius:50%;background:var(--wash)}.panel-card:before{content:"";position:absolute;left:20px;right:20px;top:0;height:2px;background:linear-gradient(90deg,var(--accent),transparent 65%)}.uptime-card:after{content:"";position:absolute;width:46px;height:46px;right:-22px;bottom:-22px;border:10px solid rgba(247,138,50,.08);border-radius:50%}.metric-track{background:#e9eef5}.project-item{position:relative;border:1px solid rgba(148,163,184,.14);background:rgba(255,255,255,.38);transition:background .3s ease,border-color .3s ease,transform .35s cubic-bezier(.16,1,.3,1),box-shadow .3s ease}.project-item:before{content:"";position:absolute;left:0;top:50%;width:2px;height:0;border-radius:3px;background:linear-gradient(#3784f6,#f78a32);transition:height .2s,top .2s}.project-item:hover{border-color:rgba(55,132,246,.24);background:#f1f6fd;transform:translateY(-3px) translateX(2px);box-shadow:0 10px 24px rgba(55,132,246,.07)}.project-item:hover:before{height:24px;top:calc(50% - 12px)}.live-dot{animation:pulse 2s infinite}@keyframes pulse{50%{opacity:.35;transform:scale(.8)}}.chart-wrap{height:190px}.theme-toggle{transition:transform .35s cubic-bezier(.16,1,.3,1),background-color .3s,color .3s,box-shadow .3s}.theme-toggle:hover{transform:translateY(-2px) rotate(-5deg);color:#3784f6}.theme-toggle:active{transform:scale(.92)}.theme-sun{display:none}.theme-moon{display:block}.theme-transitioning{overflow:hidden}.theme-curtain{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;overflow:hidden;pointer-events:none;transform:translate3d(0,105%,0);border-radius:50% 50% 0 0/4% 4% 0 0;transition:transform .68s cubic-bezier(.76,0,.24,1),border-radius .68s ease}.theme-curtain.is-covering{transform:translate3d(0,0,0);border-radius:0}.theme-curtain[data-target="dark"]{background:linear-gradient(145deg,#07111f,#0d1b30 58%,#111827);color:#f8fafc}.theme-curtain[data-target="light"]{background:linear-gradient(145deg,#f8fbff,#eef5ff 55%,#fff6ed);color:#172033}.theme-curtain:after{content:"";position:absolute;left:10%;right:10%;top:0;height:1px;background:linear-gradient(90deg,transparent,rgba(96,165,250,.8),rgba(247,138,50,.8),transparent);box-shadow:0 0 24px rgba(55,132,246,.45)}.curtain-glow{position:absolute;border-radius:999px;filter:blur(2px);opacity:.6}.curtain-glow-blue{width:420px;height:420px;left:-150px;top:-150px;background:radial-gradient(circle,rgba(55,132,246,.25),transparent 68%)}.curtain-glow-orange{width:360px;height:360px;right:-120px;bottom:-120px;background:radial-gradient(circle,rgba(247,138,50,.22),transparent 68%)}.theme-curtain-content{position:relative;z-index:1;display:flex;flex-direction:column;align-items:center;gap:10px;transform:translateY(28px);opacity:0;transition:transform .45s cubic-bezier(.16,1,.3,1) .18s,opacity .35s ease .18s}.theme-curtain.is-covering .theme-curtain-content{transform:translateY(0);opacity:1}.theme-curtain-icon{display:grid;width:58px;height:58px;place-items:center;border:1px solid rgba(255,255,255,.16);border-radius:19px;background:rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.18),0 18px 45px rgba(0,0,0,.12);backdrop-filter:blur(12px);font-size:25px}.theme-curtain[data-target="light"] .theme-curtain-icon{border-color:rgba(55,132,246,.12);background:rgba(255,255,255,.65);color:#f78a32}.theme-curtain-content p{font-size:13px;font-weight:600;letter-spacing:-.01em}.theme-curtain-content>span{font-size:9px;text-transform:uppercase;letter-spacing:.2em;opacity:.5}.curtain-sun{display:none}.theme-curtain[data-target="light"] .curtain-sun{display:block}.theme-curtain[data-target="light"] .curtain-moon{display:none}.hide{display:none!important}html.dark body{background:radial-gradient(circle at 5% 0,rgba(55,132,246,.18),transparent 25rem),radial-gradient(circle at 95% 2%,rgba(247,138,50,.14),transparent 23rem),#08111f;color:#cbd5e1}.dark .bg-white{background-color:#101b2d}.dark .bg-slate-50{background-color:#17243a}.dark .bg-blue-50{background-color:rgba(55,132,246,.13)}.dark .bg-orange-50{background-color:rgba(247,138,50,.13)}.dark .text-slate-900{color:#f8fafc}.dark .text-slate-800{color:#e2e8f0}.dark .text-slate-700{color:#cbd5e1}.dark .text-slate-500{color:#94a3b8}.dark .text-slate-400{color:#7f8da3}.dark .text-slate-300{color:#64748b}.dark .border-slate-200\/70{border-color:rgba(148,163,184,.14)}.dark .divide-slate-100>:not([hidden])~:not([hidden]){border-color:rgba(148,163,184,.1)}.dark .ring-slate-200{--tw-ring-color:rgba(148,163,184,.16)}.dark .metric-track{background:#223049}.dark .soft-shadow{box-shadow:0 12px 40px rgba(0,0,0,.22)}.dark .metric-card:hover,.dark .panel-card:hover,.dark .uptime-card:hover{box-shadow:0 20px 45px rgba(0,0,0,.32)}.dark .project-item{border-color:rgba(148,163,184,.1);background:rgba(15,27,45,.42)}.dark .project-item:hover{border-color:rgba(96,165,250,.24);background:rgba(55,132,246,.09);box-shadow:0 10px 24px rgba(0,0,0,.18)}.dark .background-art:before{opacity:.42}.dark .shape-blue{border-color:rgba(55,132,246,.13)}.dark .shape-orange{border-color:rgba(247,138,50,.11)}.dark .theme-sun{display:block;color:#f78a32}.dark .theme-moon{display:none}.dark .theme-toggle{background:#111d30}.dark input{color:#e2e8f0}.dark input::placeholder{color:#64748b}
    </style>
</head>
<body class="min-h-screen font-poppins text-slate-700 antialiased selection:bg-blue-500/20"><div class="background-art"><span class="shape shape-blue"></span><span class="shape shape-orange"></span><span class="beam"></span></div><div id="themeCurtain" class="theme-curtain" data-target="dark" aria-hidden="true"><div class="curtain-glow curtain-glow-blue"></div><div class="curtain-glow curtain-glow-orange"></div><div class="theme-curtain-content"><div class="theme-curtain-icon"><span class="iconify curtain-moon" data-icon="solar:moon-stars-bold-duotone"></span><span class="iconify curtain-sun" data-icon="solar:sun-2-bold-duotone"></span></div><p id="themeCurtainLabel">Entering dark mode</p><span>YukiLabs Workspace</span></div></div>
<div class="mx-auto max-w-6xl px-4 pb-10 sm:px-6">
    <header class="flex items-center justify-between py-6">
        <div class="flex items-center gap-3">
            <div class="grid h-9 w-9 place-items-center rounded-xl bg-blue-500 text-white shadow-lg shadow-blue-500/20"><span class="iconify text-lg" data-icon="solar:server-square-cloud-bold-duotone"></span></div>
            <div><h1 class="text-sm font-semibold tracking-tight text-slate-900">YukiLabs Workspace</h1><p class="text-[9px] uppercase tracking-[.18em] text-slate-400">Laragon Local Dashboard</p></div>
        </div>
        <div class="flex items-center gap-3"><div class="flex items-center gap-2 text-[10px] text-slate-500"><span class="live-dot h-1.5 w-1.5 rounded-full bg-emerald-500"></span><span>Live</span><span class="text-slate-300">·</span><span id="currentTime">--:-- WIB</span></div><button id="themeToggle" type="button" class="theme-toggle grid h-9 w-9 place-items-center rounded-xl bg-white text-slate-500 soft-shadow" aria-label="Switch color theme" title="Switch color theme"><span class="iconify theme-moon text-lg" data-icon="solar:moon-stars-bold-duotone"></span><span class="iconify theme-sun text-lg" data-icon="solar:sun-2-bold-duotone"></span></button></div>
    </header>

    <main class="space-y-6">
        <section class="flex flex-col justify-between gap-6 py-5 sm:flex-row sm:items-end">
            <div><p class="text-[10px] font-medium uppercase tracking-[.18em] text-blue-500">Development overview</p><h2 class="mt-2 text-2xl font-bold tracking-[-.03em] text-slate-900 sm:text-3xl capitalize">Your local workspace, at a glance.</h2><p class="mt-1 max-w-xl text-xs leading-6 text-slate-500">Monitor system resources and open any local project directly from one clean workspace.</p></div>
            <div class="uptime-card flex items-center gap-3 rounded-2xl bg-white px-4 py-3 soft-shadow"><span class="grid h-8 w-8 place-items-center rounded-lg bg-orange-50 text-orange-500"><span class="iconify text-lg" data-icon="solar:clock-circle-bold-duotone"></span></span><div><p class="text-[9px] uppercase tracking-[.15em] text-slate-400">Uptime</p><p id="uptimeValue" class="text-xs font-semibold text-slate-800"><?= htmlspecialchars($metrics['uptime']) ?></p></div></div>
        </section>

        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ([
                ['CPU', 'cpu', $metrics['cpu'] . '%', $metrics['cpu'], 'solar:cpu-bolt-bold-duotone', 'blue', $metrics['cores'] . ' Cores'],
                ['Memory', 'ram', $metrics['ram_used'], $metrics['ram'], 'material-symbols:memory-alt-rounded', 'orange', $metrics['ram'] . '% Used'],
                ['Storage', 'disk', $metrics['disk_used'], $metrics['disk'], 'solar:ssd-round-bold-duotone', 'blue', $metrics['disk_free'] . ' Free'],
                ['Projects', 'projects', count($projects), min(count($projects) * 8, 100), 'solar:folder-with-files-bold-duotone', 'orange', 'Ready to Open']
            ] as [$label, $key, $display, $value, $icon, $color, $detail]): ?>
            <article class="metric-card rounded-2xl bg-white p-4 soft-shadow" style="--accent:<?= $color === 'blue' ? '#3784f6' : '#f78a32' ?>;--wash:<?= $color === 'blue' ? 'rgba(55,132,246,.08)' : 'rgba(247,138,50,.09)' ?>">
                <div class="flex items-center justify-between"><span class="grid h-8 w-8 place-items-center rounded-lg bg-<?= $color ?>-50 text-<?= $color ?>-500"><span class="iconify text-lg" data-icon="<?= $icon ?>"></span></span><span class="text-[9px] uppercase tracking-[.14em] text-slate-400"><?= $label ?></span></div>
                <p id="<?= $key ?>Value" class="mt-4 text-xl font-semibold text-slate-900"><?= $display ?></p>
                <div class="mt-1 flex items-center justify-between gap-2"><span id="<?= $key ?>Detail" class="truncate text-[9px] text-slate-400"><?= $detail ?></span><span id="<?= $key ?>Percent" class="text-[9px] font-medium text-<?= $color ?>-500"><?= $value ?>%</span></div>
                <div class="metric-track mt-3 h-1 overflow-hidden rounded-full"><div id="<?= $key ?>Bar" class="h-full rounded-full bg-<?= $color ?>-500 transition-all duration-700" style="width:<?= $value ?>%"></div></div>
            </article>
            <?php endforeach; ?>
        </section>

        <section class="grid gap-4 lg:grid-cols-[1.6fr_1fr]">
            <div class="panel-card rounded-2xl bg-white p-5 soft-shadow" style="--accent:#3784f6">
                <div class="flex items-start justify-between"><div><h3 class="text-sm font-semibold text-slate-900 capitalize">Resource activity</h3><p class="mt-1 text-[10px] text-slate-400">Smooth continuous monitoring</p></div><span class="rounded-lg bg-blue-50 px-2.5 py-1 text-[9px] font-medium text-blue-600">REAL-TIME</span></div>
                <div class="chart-wrap mt-4"><canvas id="resourceChart"></canvas></div>
            </div>
            <div class="panel-card rounded-2xl bg-white p-5 soft-shadow" style="--accent:#f78a32">
                <h3 class="text-sm font-semibold text-slate-900 capitalize">System Information</h3>
                <div class="mt-4 divide-y divide-slate-100 capitalize">
                    <?php foreach ([
                        ['Hostname', gethostname() ?: 'Localhost', 'solar:laptop-3-bold-duotone'],
                        ['Operating system', $metrics['os'], 'solar:monitor-bold-duotone'],
                        ['Processor', $metrics['processor'], 'solar:cpu-bold-duotone'],
                        ['PHP version', PHP_VERSION, 'solar:code-circle-bold-duotone'],
                        ['Web server', $_SERVER['SERVER_SOFTWARE'] ?? 'Web Server', 'solar:server-bold-duotone']
                    ] as [$label, $value, $icon]): ?>
                    <div class="flex items-center justify-between gap-5 py-3"><span class="flex shrink-0 items-center gap-2 text-[10px] text-slate-400"><span class="grid h-6 w-6 place-items-center rounded-lg bg-slate-50 text-blue-500"><span class="iconify text-sm" data-icon="<?= $icon ?>"></span></span><?= $label ?></span><span class="truncate text-right text-[10px] font-medium text-slate-700" title="<?= htmlspecialchars((string) $value) ?>"><?= htmlspecialchars((string) $value) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section>
            <div class="flex flex-col justify-between gap-4 border-b border-slate-200/70 pb-4 sm:flex-row sm:items-end">
                <div><h3 class="text-sm font-semibold text-slate-900 capitalize">Local projects</h3><p class="mt-1 text-[10px] text-slate-400"><?= count($projects) ?> projects available through automatic virtual hosts</p></div>
                <label class="relative block sm:w-64"><span class="iconify absolute left-3 top-1/2 -translate-y-1/2 text-base text-slate-400" data-icon="solar:magnifer-linear"></span><input id="projectSearch" type="search" placeholder="Search projects" class="w-full rounded-xl bg-white py-2.5 pl-9 pr-3 text-[11px] outline-none ring-1 ring-slate-200 transition placeholder:text-slate-400 focus:ring-blue-300 capitalize"></label>
            </div>
            <div id="projectGrid" class="mt-3 grid gap-x-6 md:grid-cols-2">
                <?php foreach ($projects as $project): ?>
                <a href="http://<?= rawurlencode($project['name']) ?>.test" target="_blank" rel="noopener" data-project="<?= htmlspecialchars(strtolower($project['name'] . ' ' . $project['type'])) ?>" class="project-item group flex items-center gap-3 rounded-xl px-3 py-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-blue-500 shadow-sm"><span class="iconify text-lg" data-icon="<?= htmlspecialchars($project['icon']) ?>"></span></span>
                    <span class="min-w-0 flex-1"><span class="block truncate text-xs font-medium text-slate-800"><?= htmlspecialchars(ucwords(str_replace(['-', '_'], ' ', $project['name']))) ?></span><span class="mt-0.5 block text-[9px] text-slate-400"><?= htmlspecialchars($project['type']) ?> · Updated <?= date('M d, Y', $project['modified']) ?></span></span>
                    <span class="iconify text-base text-slate-300 transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-orange-500" data-icon="solar:arrow-right-up-linear"></span>
                </a>
                <?php endforeach; ?>
            </div>
            <div id="emptyState" class="<?= $projects ? 'hidden' : '' ?> py-10 text-center text-xs text-slate-400 capitalize">No projects found.</div>
        </section>
    </main>
    <footer class="mt-8 flex items-center justify-between border-t border-slate-200/70 py-5 text-[9px] text-slate-400 capitalize"><span>© 2026 YukiLabs. All rights reserved.</span><span>Powered by Laragon</span></footer>
</div>

<script>
function updateClock() {
    const time = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false
    }).format(new Date());
    document.getElementById('currentTime').textContent = time + ' WIB';
}

updateClock();
setInterval(updateClock, 1000);
const initial = <?= json_encode($metrics, JSON_UNESCAPED_SLASHES) ?>;
let currentUptimeSeconds = initial.uptime_seconds;

function formatUptime(seconds) {
    if (!Number.isFinite(seconds)) return 'N/A';
    const days = Math.floor(seconds / 86400);
    const hours = Math.floor((seconds % 86400) / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const remainingSeconds = Math.floor(seconds % 60);
    return (days ? days + 'd ' : '') + hours + 'h ' + minutes + 'm ' + remainingSeconds + 's';
}

function updateUptime() {
    document.getElementById('uptimeValue').textContent = formatUptime(currentUptimeSeconds);
    if (Number.isFinite(currentUptimeSeconds)) currentUptimeSeconds++;
}

const sampleInterval = 1000;
const visibleWindow = 30000;
const sampleLimit = Math.floor(visibleWindow / sampleInterval) + 2;
const startedAt = Date.now();
const seedCount = Math.floor(visibleWindow / sampleInterval) + 1;
const seedTimes = Array.from({length: seedCount}, (_, index) => startedAt - (seedCount - 1 - index) * sampleInterval);
let storedHistory = {};

try {
    storedHistory = JSON.parse(localStorage.getItem('laragonResourceHistory') || '{}');
} catch (error) {
    storedHistory = {};
}

Chart.defaults.font.family = 'Poppins';
Chart.defaults.color = '#94a3b8';

function createSeries(key, value) {
    const windowStart = startedAt - visibleWindow;
    const saved = Array.isArray(storedHistory[key])
        ? storedHistory[key].filter(point => Number.isFinite(point.x) && Number.isFinite(point.y) && point.x >= windowStart && point.x <= startedAt)
        : [];

    if (saved.length > 1) {
        if (saved[0].x > windowStart) saved.unshift({x: windowStart, y: saved[0].y});
        return saved;
    }

    return seedTimes.map(time => ({x: time, y: value}));
}

const edgeFadePlugin = {
    id: 'edgeFade',
    afterDatasetsDraw(chartInstance) {
        const {ctx, chartArea} = chartInstance;
        if (!chartArea) return;

        const dark = document.documentElement.classList.contains('dark');
        const solid = dark ? 'rgba(16,27,45,1)' : 'rgba(255,255,255,1)';
        const transparent = dark ? 'rgba(16,27,45,0)' : 'rgba(255,255,255,0)';
        const fadeWidth = Math.min(42, chartArea.width * 0.1);
        const gradient = ctx.createLinearGradient(chartArea.left, 0, chartArea.left + fadeWidth, 0);

        gradient.addColorStop(0, solid);
        gradient.addColorStop(1, transparent);

        ctx.save();
        ctx.fillStyle = gradient;
        ctx.fillRect(chartArea.left, chartArea.top, fadeWidth, chartArea.bottom - chartArea.top);
        ctx.restore();
    }
};

const chart = new Chart(document.getElementById('resourceChart'), {
    type: 'line',
    plugins: [edgeFadePlugin],
    data: {
        datasets: [
            {
                label: 'CPU',
                data: createSeries('cpu', initial.cpu),
                borderColor: '#3784f6',
                backgroundColor: 'rgba(55,132,246,.09)',
                fill: 'origin',
                tension: .42,
                cubicInterpolationMode: 'monotone',
                pointRadius: 0,
                pointHitRadius: 12,
                borderWidth: 2
            },
            {
                label: 'Memory',
                data: createSeries('ram', initial.ram),
                borderColor: '#f78a32',
                backgroundColor: 'transparent',
                tension: .38,
                cubicInterpolationMode: 'monotone',
                pointRadius: 0,
                pointHitRadius: 12,
                borderWidth: 1.8
            },
            {
                label: 'Storage',
                data: createSeries('disk', initial.disk),
                borderColor: '#94a3b8',
                backgroundColor: 'transparent',
                tension: .35,
                cubicInterpolationMode: 'monotone',
                pointRadius: 0,
                pointHitRadius: 12,
                borderWidth: 1.4
            }
        ]
    },
    options: {
        maintainAspectRatio: false,
        parsing: false,
        normalized: true,
        animations: {
            x: {duration: sampleInterval, easing: 'linear'},
            y: {duration: 900, easing: 'easeOutCubic'}
        },
        interaction: {mode: 'nearest', axis: 'x', intersect: false},
        plugins: {
            legend: {
                position: 'top',
                align: 'end',
                labels: {
                    usePointStyle: true,
                    pointStyle: 'circle',
                    boxWidth: 5,
                    boxHeight: 5,
                    padding: 15,
                    font: {size: 9}
                }
            },
            tooltip: {
                backgroundColor: '#172033',
                padding: 10,
                displayColors: true,
                callbacks: {
                    title: items => new Date(items[0].parsed.x).toLocaleTimeString([], {hour: '2-digit', minute: '2-digit', second: '2-digit'}),
                    label: context => context.dataset.label + ': ' + context.parsed.y + '%'
                }
            }
        },
        scales: {
            x: {
                type: 'linear',
                display: false,
                min: startedAt - visibleWindow,
                max: startedAt
            },
            y: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    stepSize: 25,
                    callback: value => value + '%',
                    font: {size: 9}
                },
                grid: {color: '#eef2f7'},
                border: {display: false}
            }
        }
    }
});

function setMetric(key, value, display, detail) {
    document.getElementById(key + 'Value').textContent = display;
    document.getElementById(key + 'Percent').textContent = value + '%';
    document.getElementById(key + 'Bar').style.width = value + '%';
    if (detail) document.getElementById(key + 'Detail').textContent = detail;
}

let latestMetrics = initial;
let displayedMetrics = {
    cpu: Number(initial.cpu),
    ram: Number(initial.ram),
    disk: Number(initial.disk)
};
let requestRunning = false;

function approach(current, target) {
    const difference = target - current;
    return Math.abs(difference) < 0.1 ? target : current + difference * 0.58;
}

function renderMetricsTick() {
    updateUptime();
    displayedMetrics.cpu = approach(displayedMetrics.cpu, Number(latestMetrics.cpu));
    displayedMetrics.ram = approach(displayedMetrics.ram, Number(latestMetrics.ram));
    displayedMetrics.disk = approach(displayedMetrics.disk, Number(latestMetrics.disk));

    const cpu = Math.round(displayedMetrics.cpu * 10) / 10;
    const ram = Math.round(displayedMetrics.ram * 10) / 10;
    const disk = Math.round(displayedMetrics.disk * 10) / 10;
    const now = Date.now();

    setMetric('cpu', cpu, cpu + '%', latestMetrics.cores + ' Cores');
    setMetric('ram', ram, latestMetrics.ram_used, ram + '% Used');
    setMetric('disk', disk, latestMetrics.disk_used, latestMetrics.disk_free + ' Free');

    const values = [cpu, ram, disk];

    values.forEach((value, index) => {
        const series = chart.data.datasets[index].data;
        const previousValue = series.length ? series[series.length - 1].y : value;
        series.push({x: now, y: previousValue});
    });

    chart.update('none');

    values.forEach((value, index) => {
        const series = chart.data.datasets[index].data;
        series[series.length - 1].y = value;
        while (series.length > sampleLimit) series.shift();
    });

    chart.options.scales.x.min = now - visibleWindow;
    chart.options.scales.x.max = now;

    try {
        localStorage.setItem('laragonResourceHistory', JSON.stringify({
            cpu: chart.data.datasets[0].data,
            ram: chart.data.datasets[1].data,
            disk: chart.data.datasets[2].data
        }));
    } catch (error) {
    }

    chart.update();
}

let nextUiTick = performance.now() + sampleInterval;

function runUiTicker() {
    renderMetricsTick();
    nextUiTick += sampleInterval;
    setTimeout(runUiTicker, Math.max(0, nextUiTick - performance.now()));
}

async function updateMetrics() {
    if (requestRunning) return;
    requestRunning = true;
    const requestStartedAt = performance.now();

    try {
        const response = await fetch('?metrics=1&_=' + Date.now(), {cache: 'no-store'});
        if (response.ok) {
            latestMetrics = await response.json();
            currentUptimeSeconds = latestMetrics.uptime_seconds;
        }
    } catch (error) {
    } finally {
        requestRunning = false;
        const elapsed = performance.now() - requestStartedAt;
        setTimeout(updateMetrics, Math.max(0, sampleInterval - elapsed));
    }
}

renderMetricsTick();
setTimeout(runUiTicker, sampleInterval);
updateMetrics();

function applyChartTheme() {
    const dark = document.documentElement.classList.contains('dark');
    chart.options.scales.y.grid.color = dark ? 'rgba(148,163,184,.12)' : '#eef2f7';
    chart.options.scales.y.ticks.color = dark ? '#7f8da3' : '#94a3b8';
    chart.options.plugins.legend.labels.color = dark ? '#94a3b8' : '#64748b';
    chart.options.plugins.tooltip.backgroundColor = dark ? '#020617' : '#172033';
    chart.data.datasets[2].borderColor = dark ? '#64748b' : '#94a3b8';
    chart.update('none');
}

const themeToggle = document.getElementById('themeToggle');
const themeCurtain = document.getElementById('themeCurtain');
const themeCurtainLabel = document.getElementById('themeCurtainLabel');
let themeTransitioning = false;

function wait(duration) {
    return new Promise(resolve => setTimeout(resolve, duration));
}

themeToggle.addEventListener('click', async () => {
    if (themeTransitioning) return;

    themeTransitioning = true;
    themeToggle.disabled = true;
    document.documentElement.classList.add('theme-transitioning');

    const willBeDark = !document.documentElement.classList.contains('dark');
    themeCurtain.dataset.target = willBeDark ? 'dark' : 'light';
    themeCurtainLabel.textContent = willBeDark ? 'Entering dark mode' : 'Entering light mode';

    await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    themeCurtain.classList.add('is-covering');
    await wait(680);

    document.documentElement.classList.toggle('dark', willBeDark);

    try {
        localStorage.setItem('laragon-theme', willBeDark ? 'dark' : 'light');
    } catch (error) {
    }

    applyChartTheme();
    await wait(140);
    themeCurtain.classList.remove('is-covering');
    await wait(700);

    document.documentElement.classList.remove('theme-transitioning');
    themeToggle.disabled = false;
    themeTransitioning = false;
});

applyChartTheme();
const search = document.getElementById('projectSearch');
const projects = [...document.querySelectorAll('.project-item')];
const emptyState = document.getElementById('emptyState');

search.addEventListener('input', event => {
    const query = event.target.value.toLowerCase().trim();
    let visible = 0;
    projects.forEach(project => {
        const show = project.dataset.project.includes(query);
        project.classList.toggle('hide', !show);
        if (show) visible++;
    });
    emptyState.classList.toggle('hidden', visible > 0);
});
</script>
</body>
</html>