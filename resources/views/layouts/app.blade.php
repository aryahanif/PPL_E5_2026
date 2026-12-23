<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'E-5') · ProjectFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <style>
        /*
         * One source of colour. Flat colours, one accent (navy), no gradients.
         * Contrast on white: --ink 17.9:1, --muted 7.6:1, --accent 10.4:1 (WCAG AA needs 4.5:1).
         * --line is decoration only; controls (inputs, secondary buttons) use --line-strong (4.8:1, AA non-text needs 3:1).
         */
        :root {
            --ink:#0f172a; --muted:#475569; --line:#e2e8f0; --line-strong:#64748b;
            --bg:#ffffff; --surface:#ffffff; --surface-2:#f8fafc; --chip:#f1f5f9;
            --accent:#1e3a8a; --accent-strong:#1e40af; --accent-soft:#eff6ff; --accent-ring:#bfdbfe;
            --success:#15803d; --success-soft:#f0fdf4; --danger:#b91c1c; --danger-soft:#fef2f2;
            --warning:#b45309; --warning-soft:#fffbeb; --info:#1e3a8a; --info-soft:#eff6ff;
            --ink-2:#334155;
            /* Sidebar: deep navy. Text on it: --nav-ink 12.0:1, --nav-soft 8.2:1. */
            --nav:#172554; --nav-2:#1e3a8a; --nav-active:#1e40af; --nav-ink:#dbeafe; --nav-soft:#93c5fd;
            --radius:14px; --shadow:0 1px 2px rgba(15,23,42,.05);
            --shadow-lg:0 12px 32px -12px rgba(15,23,42,.25);
        }
        * { box-sizing:border-box; }
        html, body { margin:0; }
        body { font:14px/1.55 Inter, system-ui, -apple-system, "Segoe UI", sans-serif; color:var(--ink); background:var(--bg); -webkit-font-smoothing:antialiased; }
        h1 { font-size:26px; line-height:1.2; letter-spacing:-.02em; margin:0; font-weight:700; }
        h2 { font-size:15px; margin:0; font-weight:600; letter-spacing:-.01em; }
        .icon { flex:none; vertical-align:middle; }
        .muted { color:var(--muted); }
        .mono { font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:12px; }

        /* ---------- Links and keyboard focus ---------- */
        /* Links are navy and underline on hover, so they read as clickable. */
        a { color:var(--accent); text-decoration:none; text-underline-offset:3px; }
        a:hover { color:var(--accent-strong); text-decoration:underline; }
        /* Menus, tabs and button-links already look clickable: no underline. */
        .nav a:hover, .tabs a:hover, a.btn:hover, .brand:hover { text-decoration:none; }
        /* One visible focus ring for keyboard users on everything clickable. */
        a:focus-visible, button:focus-visible, .btn:focus-visible, label:focus-visible, summary:focus-visible {
            outline:2px solid var(--accent); outline-offset:2px; border-radius:6px;
        }

        /* ---------- App shell ---------- */
        .shell { display:grid; grid-template-columns:256px 1fr; min-height:100vh; }
        .sidebar { position:sticky; top:0; height:100vh; display:flex; flex-direction:column; gap:20px; padding:20px 14px; background:var(--nav); color:var(--nav-ink); overflow-y:auto; }
        /* A navy focus ring would vanish on the navy sidebar: use white there. */
        .sidebar :focus-visible { outline-color:#fff; }
        .brand { display:flex; align-items:center; gap:10px; padding:0 8px; color:#fff; font-weight:700; font-size:16px; }
        .brand-mark { width:32px; height:32px; border-radius:8px; display:grid; place-items:center; background:#fff; color:var(--nav); }
        .brand small { display:block; font-size:11px; font-weight:500; color:var(--nav-soft); }
        .nav-label { padding:0 10px; font-size:11px; font-weight:600; letter-spacing:.08em; text-transform:uppercase; color:var(--nav-soft); }
        .nav { display:flex; flex-direction:column; gap:2px; }
        .nav a, .nav span { display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:8px; color:var(--nav-ink); font-weight:500; }
        .nav a:hover { background:var(--nav-2); color:#fff; }
        .nav a.active { background:var(--nav-active); color:#fff; font-weight:600; box-shadow:inset 3px 0 0 #fff; }
        .nav span.soon { color:var(--nav-soft); cursor:default; }
        .nav .chip { margin-left:auto; font-size:10px; padding:1px 7px; border-radius:999px; background:var(--nav-2); color:var(--nav-ink); }
        .me { margin-top:auto; display:flex; align-items:center; gap:10px; padding:12px 10px; border-top:1px solid var(--nav-2); }
        .me div { min-width:0; flex:1; }
        .me strong { display:block; color:#fff; font-size:13px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .me small { color:var(--nav-soft); font-size:12px; }
        .me form { margin:0; }
        .me button { width:36px; padding:0; background:transparent; border-color:transparent; color:var(--nav-ink); }
        .me button:not(:disabled):hover { color:#fff; background:var(--nav-2); }

        .topbar { position:sticky; top:0; z-index:5; display:flex; align-items:center; gap:16px; height:60px; padding:0 28px; background:rgba(255,255,255,.92); backdrop-filter:blur(8px); border-bottom:1px solid var(--line); }
        .crumbs { display:flex; align-items:center; gap:6px; color:var(--muted); font-weight:500; white-space:nowrap; overflow:hidden; }
        .crumbs a { color:var(--muted); } .crumbs a:hover { color:var(--accent); }
        .crumbs strong { color:var(--ink); font-weight:600; }
        .search { margin-left:auto; display:flex; align-items:center; gap:8px; width:min(340px, 40vw); padding:8px 12px; border:1px solid var(--line); border-radius:8px; background:var(--surface-2); color:var(--muted); }
        .search kbd { margin-left:auto; font:600 11px Inter, sans-serif; padding:1px 6px; border:1px solid var(--line); border-radius:6px; background:#fff; }
        .bell { position:relative; display:grid; place-items:center; width:36px; height:36px; border-radius:8px; border:1px solid var(--line); background:#fff; color:var(--muted); }
        .bell::after { content:""; position:absolute; top:7px; right:8px; width:7px; height:7px; border-radius:50%; background:var(--danger); border:2px solid #fff; }
        /* Column layout so the footer stays at the bottom of the screen even when the page is short. */
        .main { display:flex; flex-direction:column; min-height:100vh; min-width:0; }
        .content { flex:1 0 auto; padding:28px; max-width:1200px; width:100%; margin:0 auto; }
        .app-footer { display:flex; justify-content:space-between; gap:8px 20px; flex-wrap:wrap; padding:14px 28px; border-top:1px solid var(--line); color:var(--muted); font-size:11px; }
        #nav-toggle, .nav-open { display:none; }

        @media (max-width:900px) {
            .shell { grid-template-columns:1fr; }
            .sidebar { position:fixed; inset:0 auto 0 0; width:264px; z-index:20; transform:translateX(-100%); transition:transform .2s; }
            #nav-toggle:checked ~ .shell .sidebar { transform:none; box-shadow:var(--shadow-lg); }
            .nav-open { display:grid; place-items:center; width:36px; height:36px; border-radius:8px; border:1px solid var(--line-strong); background:#fff; cursor:pointer; }
            .topbar { padding:0 16px; } .search { display:none; }
            .content { padding:20px 16px; }
            .app-footer { padding:14px 16px; }
        }

        /* ---------- Page building blocks ---------- */
        .back { display:inline-flex; align-items:center; gap:6px; margin-bottom:14px; color:var(--muted); font-weight:500; }
        .back:hover { color:var(--accent); }
        .page-head { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; flex-wrap:wrap; margin-bottom:22px; }
        .page-head p { margin:6px 0 0; }
        .card { background:var(--surface); border:1px solid var(--line); border-radius:var(--radius); box-shadow:var(--shadow); padding:20px; }
        .card + .card, .stack > * + * { margin-top:16px; }
        /* Cards side by side in a grid are spaced by the grid gap, not by margin. */
        .grid > .card + .card { margin-top:0; }
        .card-head { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; }
        .card-title { display:flex; align-items:center; gap:10px; }
        /* Form buttons: secondary first, main action last (on the right). */
        .card-foot { display:flex; justify-content:flex-end; align-items:center; gap:8px; margin:20px -20px -20px; padding:14px 20px; background:var(--surface-2); border-top:1px solid var(--line); border-radius:0 0 var(--radius) var(--radius); }
        .step { display:inline-grid; place-items:center; min-width:28px; height:24px; border-radius:6px; background:var(--accent-soft); color:var(--accent); font-size:12px; font-weight:700; }
        .count { display:inline-grid; place-items:center; min-width:22px; height:20px; padding:0 6px; border-radius:999px; background:var(--chip); color:var(--muted); font-size:11px; font-weight:700; }
        .grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:16px; }
        .cols { display:grid; grid-template-columns:1fr 1fr; gap:0 18px; }
        .split { display:grid; grid-template-columns:minmax(0, 2fr) minmax(280px, 1fr); gap:16px; align-items:start; }
        @media (max-width:760px) { .cols, .split { grid-template-columns:1fr; } }

        /* Project header: plain white, a thin line below, main action on the right. */
        .hero { display:flex; justify-content:space-between; align-items:flex-end; gap:20px; flex-wrap:wrap; padding:0 0 20px; margin-bottom:24px; border-bottom:1px solid var(--line); }
        .hero p { margin:6px 0 0; color:var(--muted); }
        .hero .tag { display:inline-flex; align-items:center; gap:6px; padding:2px 10px; border-radius:999px; background:var(--chip); color:var(--ink-2); font-size:12px; font-weight:600; }
        .hero .tag i { width:7px; height:7px; border-radius:50%; background:var(--success); }
        .hero-side { display:flex; align-items:center; gap:8px; }

        /* KPI tiles */
        .kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:14px; margin-bottom:20px; }
        .kpi { display:flex; align-items:center; gap:14px; padding:16px; background:var(--surface); border:1px solid var(--line); border-radius:var(--radius); box-shadow:var(--shadow); }
        .kpi-icon { display:grid; place-items:center; width:42px; height:42px; border-radius:10px; }
        .kpi strong { display:block; font-size:22px; line-height:1.1; letter-spacing:-.02em; }
        .kpi span { color:var(--muted); font-size:12px; font-weight:500; }
        .tone-accent { background:var(--accent-soft); color:var(--accent); }
        .tone-info { background:var(--info-soft); color:var(--info); }
        .tone-success { background:var(--success-soft); color:var(--success); }
        .tone-danger { background:var(--danger-soft); color:var(--danger); }
        .tone-warning { background:var(--warning-soft); color:var(--warning); }

        /* Tabs */
        .tabs { display:flex; gap:4px; padding:4px; border-radius:10px; background:var(--chip); border:1px solid var(--line); width:max-content; max-width:100%; overflow-x:auto; }
        .tabs a { display:flex; align-items:center; gap:6px; padding:6px 12px; border-radius:7px; color:var(--muted); font-weight:600; white-space:nowrap; }
        .tabs a:hover { color:var(--ink); }
        .tabs a.active { background:#fff; color:var(--accent); box-shadow:0 0 0 1px var(--line), var(--shadow); }
        .tabs a .count { background:transparent; }
        .tabs a.active .count { background:var(--accent-soft); color:var(--accent); }

        /* Tables */
        .table-card { background:var(--surface); border:1px solid var(--line); border-radius:var(--radius); box-shadow:var(--shadow); overflow:auto; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:14px 16px; border-bottom:1px solid var(--line); vertical-align:middle; }
        tr:last-child td { border-bottom:0; }
        tbody tr:hover td { background:var(--surface-2); }
        th { font-size:11px; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); font-weight:600; background:var(--surface-2); white-space:nowrap; }
        /* Whole row clickable: the row's one link is stretched over it (no JavaScript). */
        tr.row-link { position:relative; }
        tr.row-link .stretched::after { content:""; position:absolute; inset:0; }
        /* .stacked: on a phone every row becomes a block, each cell labelled by its data-label. */
        @media (max-width:760px) {
            table.stacked, .stacked tbody, .stacked tr, .stacked td { display:block; }
            .stacked thead { display:none; }
            .stacked tr { padding:12px 16px; border-bottom:1px solid var(--line); }
            .stacked tr:last-child { border-bottom:0; }
            .stacked td { padding:5px 0; border-bottom:0; }
            .stacked td[data-label] { display:flex; justify-content:space-between; align-items:center; gap:16px; }
            .stacked td[data-label]::before { content:attr(data-label); color:var(--muted); font-size:12px; font-weight:600; }
        }
        .date-chip { display:flex; align-items:center; gap:12px; }
        .date-chip b { display:grid; place-items:center; width:46px; height:46px; border-radius:10px; background:var(--accent-soft); color:var(--accent); font-size:16px; line-height:1; text-align:center; }
        .date-chip b small { display:block; font-size:10px; font-weight:600; text-transform:uppercase; }
        .sub { display:flex; align-items:center; gap:5px; margin-top:2px; color:var(--muted); font-size:12px; }
        .stack-avatars { display:flex; }
        .stack-avatars .avatar { margin-left:-8px; border:2px solid #fff; }
        .stack-avatars .avatar:first-child { margin-left:0; }
        .stack-avatars .more { display:grid; place-items:center; width:28px; height:28px; margin-left:-8px; border-radius:50%; border:2px solid #fff; background:var(--chip); color:var(--muted); font-size:11px; font-weight:700; }

        /* Avatars and badges. Badges: soft background, dark text of the same hue. */
        .avatar { --size:32px; display:inline-grid; place-items:center; width:var(--size); height:var(--size); border-radius:50%; font-size:calc(var(--size) * .38); font-weight:700; flex:none; }
        .badge { display:inline-flex; align-items:center; gap:6px; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:700; letter-spacing:.02em; background:var(--chip); color:var(--ink-2); border:1px solid transparent; white-space:nowrap; }
        .badge i { width:6px; height:6px; border-radius:50%; background:currentColor; }
        .badge.info { background:var(--info-soft); color:var(--info); border-color:var(--accent-ring); }
        .badge.success { background:var(--success-soft); color:var(--success); border-color:#bbf7d0; }
        .badge.danger { background:var(--danger-soft); color:var(--danger); border-color:#fecaca; }
        .badge.warning { background:var(--warning-soft); color:var(--warning); border-color:#fde68a; }
        .role { display:inline-block; padding:1px 7px; border-radius:6px; background:var(--chip); color:var(--muted); font-size:11px; font-weight:700; }

        /* Key-value lists */
        dl.kv { margin:0; display:grid; gap:14px; }
        dl.kv dt { font-size:11px; font-weight:600; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); }
        dl.kv dd { margin:3px 0 0; font-weight:500; }

        /* People list */
        .people { list-style:none; margin:0; padding:0; }
        .people li { display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid var(--line); }
        .people li:last-child { border-bottom:0; }
        .people .who { flex:1; min-width:0; }
        .people .who strong { display:block; }

        /* Timeline */
        .timeline { list-style:none; margin:0; padding:0; position:relative; }
        .timeline li { position:relative; padding:0 0 18px 26px; }
        .timeline li::before { content:""; position:absolute; left:6px; top:18px; bottom:0; width:2px; background:var(--line); }
        .timeline li:last-child::before { display:none; }
        .timeline li::after { content:""; position:absolute; left:0; top:4px; width:14px; height:14px; border-radius:50%; background:#fff; border:3px solid var(--accent); }
        .timeline small { display:block; color:var(--muted); }

        /* Stepper (MoM flow) */
        .stepper { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
        .stepper span { display:inline-flex; align-items:center; gap:6px; padding:6px 10px; border-radius:8px; background:var(--chip); color:var(--muted); font-size:12px; font-weight:700; }
        .stepper span.on { background:var(--accent-soft); color:var(--accent); box-shadow:inset 0 0 0 1px var(--accent-ring); }
        .stepper .icon { color:var(--line-strong); }

        /* Alerts and toast */
        .alert { display:flex; gap:10px; align-items:flex-start; padding:12px 14px; border-radius:10px; border:1px solid transparent; margin-bottom:16px; font-size:13px; font-weight:500; }
        .alert ul { margin:4px 0 0; padding-left:18px; font-weight:400; }
        .alert.success { background:var(--success-soft); color:var(--success); border-color:#bbf7d0; }
        .alert.danger { background:var(--danger-soft); color:var(--danger); border-color:#fecaca; }
        .alert.info { background:var(--accent-soft); color:var(--accent); border-color:var(--accent-ring); }
        .toast { position:fixed; right:24px; bottom:24px; z-index:30; display:flex; align-items:center; gap:10px; padding:12px 16px; border-radius:10px; background:var(--ink); color:#fff; font-weight:500; box-shadow:var(--shadow-lg); animation:toast 5s forwards; }
        .toast .icon { color:#4ade80; }
        @keyframes toast { 0% { opacity:0; transform:translateY(8px); } 6%, 85% { opacity:1; transform:none; } 100% { opacity:0; visibility:hidden; } }

        /* Empty state */
        .empty { display:grid; justify-items:center; gap:8px; padding:48px 20px; text-align:center; }
        .empty .ring { display:grid; place-items:center; width:56px; height:56px; border-radius:50%; background:var(--accent-soft); color:var(--accent); }
        .empty p { margin:0; }

        /* Forms */
        .field { margin-bottom:18px; }
        /* :not(.choice): choice cards are labels too, and must keep their own flex layout and padding. */
        .field label:not(.choice), .field legend { display:block; font-size:13px; font-weight:600; margin-bottom:7px; padding:0; }
        .req { color:var(--danger); }
        .hint { margin-top:6px; color:var(--muted); font-size:12px; }
        .input { position:relative; }
        .input .icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--muted); pointer-events:none; }
        /* :not() raises specificity above input[type=text] below, whose padding shorthand would hide the icon gap. */
        .input input:not([type=checkbox]):not([type=radio]) { padding-left:38px; }
        input[type=text], input[type=password], input[type=date], input[type=time], select, textarea {
            width:100%; font:inherit; padding:9px 12px; border:1px solid var(--line-strong); border-radius:8px; background:#fff; color:var(--ink); transition:border-color .15s, box-shadow .15s;
        }
        input:focus, select:focus, textarea:focus { outline:0; border-color:var(--accent); box-shadow:0 0 0 3px var(--accent-ring); }
        input[readonly] { background:var(--surface-2); color:var(--muted); border-color:var(--line); }
        .invalid input, .invalid select, .invalid textarea, .invalid .choices { border-color:var(--danger); box-shadow:0 0 0 3px var(--danger-soft); }
        .field-error { display:flex; align-items:center; gap:5px; margin-top:6px; color:var(--danger); font-size:12px; font-weight:500; }
        fieldset { border:0; margin:0; padding:0; min-width:0; }
        .choices { display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:10px; border-radius:10px; }
        .choice { position:relative; display:flex; align-items:center; gap:10px; padding:12px; border:1px solid var(--line); border-radius:10px; background:#fff; font-weight:500; cursor:pointer; transition:border-color .15s, box-shadow .15s; }
        .choice:hover { border-color:var(--line-strong); }
        .choice input { position:absolute; opacity:0; }
        .choice .tick { margin-left:auto; display:grid; place-items:center; width:20px; height:20px; border-radius:6px; border:1.5px solid var(--line-strong); color:transparent; }
        .choice:has(input:checked) { border-color:var(--accent); box-shadow:0 0 0 1px var(--accent); }
        .choice:has(input:checked) .tick { background:var(--accent); border-color:var(--accent); color:#fff; }
        .choice:has(input:focus-visible) { outline:2px solid var(--accent); outline-offset:2px; }

        /* ---------- Buttons ----------
         * One size for every button (36px high, 8px radius). <a class="btn"> looks the same as <button>.
         *   default   secondary: white, grey outline
         *   .primary  main action: solid navy (one per form or page head, placed last / on the right)
         *   .danger   destructive: red outline
         *   .link     text-only action that sits inline
         */
        button, .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:36px; padding:0 14px; font:inherit; font-size:14px; font-weight:600; line-height:1; white-space:nowrap; text-decoration:none; border:1px solid var(--line-strong); border-radius:8px; background:var(--surface); color:var(--ink); cursor:pointer; transition:background .15s, border-color .15s, color .15s; }
        button:not(:disabled):hover, .btn:hover { background:var(--surface-2); color:var(--ink); }
        button.primary, .btn.primary { background:var(--accent); border-color:var(--accent); color:#fff; }
        button.primary:not(:disabled):hover, .btn.primary:hover { background:var(--accent-strong); border-color:var(--accent-strong); color:#fff; }
        button.danger, .btn.danger { background:var(--surface); border-color:var(--danger); color:var(--danger); }
        button.danger:not(:disabled):hover, .btn.danger:hover { background:var(--danger-soft); color:var(--danger); }
        button.link, .btn.link { height:auto; padding:0; border:0; background:none; color:var(--accent); }
        button.link:not(:disabled):hover, .btn.link:hover { background:none; color:var(--accent-strong); text-decoration:underline; }
        /* .sm: compact size for actions inside table rows. */
        button.sm, .btn.sm { height:30px; padding:0 10px; gap:6px; font-size:13px; }
        button:disabled, .btn[aria-disabled=true] { opacity:.5; cursor:not-allowed; }
        .actions { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
        .actions form, .hero-side form, .page-head form { margin:0; }

        /* Guest pages (dev login, F-1 login) */
        /* The card is centred in the free space (margin:auto); the footer sits at the bottom, full width. */
        .guest { min-height:100vh; display:flex; flex-direction:column; align-items:center; padding:24px 16px 0; background:var(--surface-2); }
        .guest > :first-child { margin-top:auto; }
        .guest > .app-footer { align-self:stretch; margin:auto -16px 0; padding-top:14px; }
        .guest-card { width:min(640px, 100%); }
        /* The brand is white on the navy sidebar; on the light login page it is navy. */
        .guest .brand { color:var(--ink); }
        .guest .brand small { color:var(--muted); }
        .guest .brand-mark { background:var(--nav); color:#fff; }
    </style>
</head>
<body>
@auth
    @inject('currentProject', 'App\Services\CurrentProject')
    @php
        $me = auth()->user();
        $roleNames = ['PM' => 'Project Manager', 'TL' => 'Technical Lead', 'TW' => 'Technical Writer'];
        $pageProject = $project ?? null;
        $current = $currentProject->resolve($me, $pageProject);
        // /projects and /projects/{projectId}; is('projects/*') would also match the pages below it.
        $onProjects = preg_match('#^projects(/[^/]+)?$#', request()->path()) === 1;
    @endphp
    <input type="checkbox" id="nav-toggle" hidden>
    <div class="shell">
        <aside class="sidebar">
            <div class="brand">
                <span class="brand-mark"><x-icon name="layers" size="18" /></span>
                <div>ProjectFlow<small>E-5 Pengawasan</small></div>
            </div>

            <div>
                <div class="nav-label">Menu</div>
                <nav class="nav">
                    <a href="/projects" @class(['active' => $onProjects])><x-icon name="folder" /> Proyek</a>
                    @if ($current)
                        <a href="/projects/{{ $current->projectId }}/meetings" @class(['active' => ! $onProjects && ! request()->is('projects/*/moms', 'moms/*', 'meetings/*/mom/*', 'projects/*/action-items', 'action-items*', 'projects/*/risk-issues*', 'risk-issues/*', 'projects/*/change-requests*', 'change-requests/*', 'projects/*/audit')])><x-icon name="calendar" /> Rapat</a>
                        <a href="/projects/{{ $current->projectId }}/moms" @class(['active' => request()->is('projects/*/moms', 'moms/*', 'meetings/*/mom/*')])><x-icon name="file" /> MoM</a>
                    @endif
                    {{-- Without a page project this stays the cross-project list. --}}
                    @if ($pageProject)
                        <a href="/projects/{{ $pageProject->projectId }}/action-items" @class(['active' => request()->is('projects/*/action-items', 'action-items/*')])><x-icon name="check-square" /> Action Items</a>
                    @else
                        <a href="/action-items" @class(['active' => request()->is('action-items')])><x-icon name="check-square" /> Action Items</a>
                    @endif
                    @if ($current)
                        <a href="/projects/{{ $current->projectId }}/change-requests" @class(['active' => request()->is('projects/*/change-requests*', 'change-requests/*')])><x-icon name="change" /> Change Request</a>
                        <a href="/projects/{{ $current->projectId }}/risk-issues" @class(['active' => request()->is('projects/*/risk-issues*', 'risk-issues/*')])><x-icon name="alert" /> Risiko &amp; Isu</a>
                        @can('viewAny', App\Models\AuditEvent::class)
                            <a href="/projects/{{ $current->projectId }}/audit" @class(['active' => request()->is('projects/*/audit')])><x-icon name="clock" /> Jejak Audit</a>
                        @endcan
                    @endif
                </nav>
            </div>

            <div class="me">
                <x-avatar :name="$me->displayName" size="34" />
                <div>
                    <strong>{{ $me->displayName }}</strong>
                    <small>{{ $roleNames[$me->role->value] }}</small>
                </div>
                <form method="POST" action="/logout">
                    @csrf
                    <button type="submit" title="Keluar" aria-label="Keluar"><x-icon name="logout" /></button>
                </form>
            </div>
        </aside>

        <div class="main">
            <header class="topbar">
                <label for="nav-toggle" class="nav-open" aria-label="Buka menu"><x-icon name="menu" /></label>
                <nav class="crumbs">
                    <a href="/projects">Proyek</a>
                    @if ($pageProject)
                        <x-icon name="chevron-right" size="14" /><span>{{ $pageProject->name }}</span>
                    @endif
                    <x-icon name="chevron-right" size="14" /><strong>@yield('title', 'E-5')</strong>
                </nav>
                <div class="search"><x-icon name="search" size="16" /> Cari rapat, MoM, action item… <kbd>Ctrl K</kbd></div>
                <span class="bell" title="Notifikasi"><x-icon name="bell" size="17" /></span>
            </header>

            <main class="content">
                @yield('content')
            </main>
            <footer class="app-footer">
                <strong>E5 {{ config('app.version') }}</strong>
                <span>Mode:
                    @foreach (['D-1' => 'd1', 'F-1' => 'f1', 'E-3' => 'e3', 'E-4' => 'e4'] as $dependency => $mode)
                        {{ $dependency }} {{ config('e5.modes.'.$mode) }}{{ ! $loop->last ? ' · ' : '' }}
                    @endforeach
                </span>
            </footer>
        </div>
    </div>

    @if (session('status'))
        <div class="toast" role="status"><x-icon name="check" /> {{ session('status') }}</div>
    @endif
@else
    <main class="guest">
        @yield('content')
        <footer class="app-footer">
            <strong>E5 {{ config('app.version') }}</strong>
            <span>Mode:
                @foreach (['D-1' => 'd1', 'F-1' => 'f1', 'E-3' => 'e3', 'E-4' => 'e4'] as $dependency => $mode)
                    {{ $dependency }} {{ config('e5.modes.'.$mode) }}{{ ! $loop->last ? ' · ' : '' }}
                @endforeach
            </span>
        </footer>
    </main>
@endauth
</body>
</html>
