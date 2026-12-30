<?php
$user = current_user();
$flashes = take_flashes();
$currentPath = (string)($GLOBALS['bt_path'] ?? '');
$navItems = [
    ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'layout-dashboard'],
    ['label' => 'Transactions', 'href' => '/transactions', 'icon' => 'receipt-text'],
    ['label' => 'Transfers', 'href' => '/transfers', 'icon' => 'repeat'],
    ['label' => 'Holdings', 'href' => '/holdings', 'icon' => 'wallet'],
    ['label' => 'Categories', 'href' => '/categories', 'icon' => 'tags'],
    ['label' => 'Reports', 'href' => '/reports', 'icon' => 'bar-chart-3'],
];
$isActive = static function (string $href) use ($currentPath): bool {
    return $currentPath === $href || ($href !== '/' && strpos($currentPath, $href . '/') === 0);
};
$initials = 'BT';
if ($user) {
    $parts = preg_split('/\s+/', trim((string)$user['name'])) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $initials .= strtoupper(substr($p, 0, 1));
        }
    }
    if ($initials === '') {
        $initials = 'U';
    }
}
$flashHtml = '';
foreach ($flashes as $f) {
    $ok = (($f['type'] ?? '') === 'success');
    $flashHtml .= '<div class="mb-4 rounded-xl border px-4 py-3 text-sm ' . ($ok ? 'border-emerald-200 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-800' : 'border-red-200 bg-red-50 dark:bg-red-900/20 text-red-800') . '">' . e($f['message'] ?? '') . '</div>';
}
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'BirrTrack') ?> · BirrTrack</title>
<link rel="icon" href="data:,">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.14/dist/full.min.css" rel="stylesheet" type="text/css">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    darkMode: 'class',
    theme: {
      extend: {
        fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
        colors: {
          brand: {
            50: '#ecfdf5', 100: '#d1fae5', 200: '#a7f3d0', 300: '#6ee7b7', 400: '#34d399',
            500: '#10b981', 600: '#059669', 700: '#047857', 800: '#065f46', 900: '#064e3b'
          }
        }
      }
    }
  };
</script>
<meta name="color-scheme" content="light dark">
<link rel="stylesheet" href="<?= e(asset('/assets/app.css')) ?>?v=4">
<script>
  (function () {
    try {
      var saved = localStorage.getItem('bt-theme');
      var systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
      var dark = saved ? saved === 'dark' : systemDark;
      if (dark) document.documentElement.classList.add('dark');
    } catch (e) {}
  })();
</script>
</head>
<body class="min-h-screen bg-slate-50 dark:bg-slate-900 font-sans text-slate-800 dark:text-slate-200 antialiased dark:bg-slate-900 dark:text-slate-100">
<?php if (!$user): ?>
  <div class="flex min-h-screen flex-col">
    <header class="flex items-center justify-center px-6 py-6">
      <a href="<?= e(url('/')) ?>" class="flex items-center gap-2.5">
        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-lg font-extrabold text-white shadow-sm">B</span>
        <span class="text-xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Birr<span class="text-brand-600">Track</span></span>
      </a>
    </header>
    <main class="flex flex-1 items-start justify-center px-4 pb-12">
      <div class="w-full max-w-md">
        <?= $flashHtml ?>
        <?= $content ?>
      </div>
    </main>
    <footer class="pb-6 text-center text-xs text-slate-400 dark:text-slate-500">BirrTrack · Personal expense tracker in Ethiopian Birr (ETB)</footer>
  </div>
<?php else: ?>
  <div class="min-h-screen lg:flex" x-data="{ navOpen: false }">
    <aside class="fixed inset-y-0 left-0 z-20 hidden w-64 flex-col border-r border-slate-200 dark:border-slate-700 bg-white dark:border-slate-700 dark:bg-slate-800 lg:flex">
      <div class="flex h-16 items-center gap-2.5 border-b border-slate-100 dark:border-slate-700 px-6 dark:border-slate-700">
        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-lg font-extrabold text-white shadow-sm">B</span>
        <span class="text-lg font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Birr<span class="text-brand-600">Track</span></span>
      </div>
      <nav class="flex-1 space-y-1 overflow-y-auto p-4">
        <?php foreach ($navItems as $item): $active = $isActive($item['href']); ?>
          <a href="<?= e(url($item['href'])) ?>" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition <?= $active ? 'bg-brand-50 dark:bg-brand-900/30 font-semibold text-brand-700 dark:bg-brand-900/30 dark:text-brand-300' : 'font-medium text-slate-600 dark:text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:bg-slate-700 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-slate-100' ?>">
            <i data-lucide="<?= e($item['icon']) ?>" class="h-[18px] w-[18px]"></i>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="border-t border-slate-100 dark:border-slate-700 p-4">
        <a href="<?= e(url('/profile')) ?>" class="flex items-center gap-3 rounded-xl p-2 hover:bg-slate-50 dark:hover:bg-slate-700">
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-900/40 text-sm font-bold text-brand-700 dark:text-brand-300"><?= e($initials) ?></span>
          <span class="min-w-0">
            <span class="block truncate text-sm font-semibold text-slate-800 dark:text-slate-200"><?= e($user['name']) ?></span>
            <span class="block truncate text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= e($user['email']) ?></span>
          </span>
        </a>
        <button type="button" onclick="toggleTheme()" aria-label="Toggle theme" class="mb-2 flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 text-sm font-medium text-slate-600 dark:text-slate-400 dark:text-slate-500 transition hover:bg-slate-50 dark:bg-slate-900 hover:text-slate-900 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-slate-100">
          <i data-lucide="sun" class="h-4 w-4 dark:hidden"></i>
          <i data-lucide="moon" class="h-4 w-4 hidden dark:block"></i>
          <span class="dark:hidden">Dark mode</span>
          <span class="hidden dark:inline">Light mode</span>
        </button>
        <form method="post" action="<?= e(url('/logout')) ?>" class="mt-2">
          <?= csrf_field() ?>
          <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 text-sm font-medium text-slate-600 dark:text-slate-400 dark:text-slate-500 transition hover:bg-slate-50 dark:bg-slate-900 hover:text-slate-900 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-slate-100">
            <i data-lucide="log-out" class="h-4 w-4"></i> Sign out
          </button>
        </form>
      </div>
    </aside>

    <div class="sticky top-0 z-30 border-b border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800 lg:hidden">
      <div class="flex h-16 items-center justify-between px-4">
        <a href="<?= e(url('/dashboard')) ?>" class="flex items-center gap-2">
          <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-600 text-base font-extrabold text-white">B</span>
          <span class="text-lg font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Birr<span class="text-brand-600">Track</span></span>
        </a>
        <button type="button" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300" @click="navOpen = true" aria-label="Open menu">
          <i data-lucide="menu" class="h-5 w-5"></i>
        </button>
      </div>
      <div class="fixed inset-0 z-40" x-show="navOpen" x-cloak>
        <div class="absolute inset-0 bg-slate-900/40" @click="navOpen = false"></div>
        <div class="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-white dark:bg-slate-800 p-5 shadow-xl dark:bg-slate-800" @click.outside="navOpen = false">
          <div class="mb-5 flex items-center justify-between">
            <span class="text-lg font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Birr<span class="text-brand-600">Track</span></span>
            <button type="button" class="rounded-lg p-1.5 text-slate-500 dark:text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-700" @click="navOpen = false" aria-label="Close menu">
              <i data-lucide="x" class="h-5 w-5"></i>
            </button>
          </div>
          <nav class="flex-1 space-y-1">
            <?php foreach ($navItems as $item): $active = $isActive($item['href']); ?>
              <a href="<?= e(url($item['href'])) ?>" @click="navOpen = false" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition <?= $active ? 'bg-brand-50 dark:bg-brand-900/30 font-semibold text-brand-700 dark:bg-brand-900/30 dark:text-brand-300' : 'font-medium text-slate-600 dark:text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700' ?>">
                <i data-lucide="<?= e($item['icon']) ?>" class="h-[18px] w-[18px]"></i>
                <span><?= e($item['label']) ?></span>
              </a>
            <?php endforeach; ?>
          </nav>
          <div class="border-t border-slate-100 dark:border-slate-700 pt-4">
            <button type="button" onclick="toggleTheme()" aria-label="Toggle theme" class="mb-3 flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
              <i data-lucide="sun" class="h-4 w-4 dark:hidden"></i>
              <i data-lucide="moon" class="h-4 w-4 hidden dark:block"></i>
              <span class="dark:hidden">Dark mode</span>
              <span class="hidden dark:inline">Light mode</span>
            </button>
            <a href="<?= e(url('/profile')) ?>" @click="navOpen = false" class="mb-3 flex items-center gap-3 rounded-xl p-2 hover:bg-slate-50 dark:hover:bg-slate-700">
              <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-900/40 text-sm font-bold text-brand-700 dark:text-brand-300"><?= e($initials) ?></span>
              <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-800 dark:text-slate-200"><?= e($user['name']) ?></span>
                <span class="block truncate text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= e($user['email']) ?></span>
              </span>
            </a>
            <form method="post" action="<?= e(url('/logout')) ?>">
              <?= csrf_field() ?>
              <button type="submit" class="bt-btn bt-btn-secondary w-full"><i data-lucide="log-out" class="h-4 w-4"></i> Sign out</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="flex-1 lg:pl-64">
      <main class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <?= $flashHtml ?>
        <?= $content ?>
      </main>
    </div>
  </div>
<?php endif; ?>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js" defer></script>
<script src="<?= e(asset('/assets/app.js')) ?>?v=4"></script>
<script>
  function toggleTheme() {
    var html = document.documentElement;
    var isDark = html.classList.toggle('dark');
    try { localStorage.setItem('bt-theme', isDark ? 'dark' : 'light'); } catch (e) {}
  }
  if (window.matchMedia) {
    try {
      window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
        if (!localStorage.getItem('bt-theme')) {
          document.documentElement.classList.toggle('dark', e.matches);
        }
      });
    } catch (e) {}
  }
</script>
</body>
</html>
