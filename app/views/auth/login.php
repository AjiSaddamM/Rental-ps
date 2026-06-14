<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>public/css/style.css">
<style>
/* ── Login page overrides ───────────────────────────── */
*,*::before,*::after{box-sizing:border-box}
body{margin:0;display:flex;align-items:center;justify-content:center;min-height:100vh;background:var(--bg)}
.lc{background:var(--bg2);border:1px solid var(--border);border-radius:18px;padding:30px 28px;width:100%;max-width:370px}
.lc-logo{text-align:center;margin-bottom:22px}
.lc-icon{width:54px;height:54px;background:var(--accent);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 10px}
.lc-title{font-size:19px;font-weight:700;color:var(--text)}
.lc-sub{font-size:11px;color:var(--text3);margin-top:3px}
/* tabs */
.tabs{display:flex;gap:6px;background:var(--bg3);border-radius:10px;padding:4px;margin-bottom:20px}
.tab{flex:1;padding:7px 0;border:none;border-radius:7px;background:transparent;color:var(--text2);font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:5px;transition:all .15s}
.tab.on{background:var(--accent);color:#fff}
/* flash */
.flash{padding:9px 12px;border-radius:8px;font-size:12px;margin-bottom:14px;display:flex;align-items:center;gap:7px}
.flash-err{background:#ff4d4f22;border:1px solid #ff4d4f55;color:#ff8080}
/* form */
.fg{margin-bottom:14px}
.fg label{display:block;font-size:11px;font-weight:600;color:var(--text2);margin-bottom:5px}
/* input wrap: icon kiri + toggle kanan */
.iw{position:relative;display:block}
.iw .ii{position:absolute;left:10px;top:50%;transform:translateY(-50%);font-size:15px;color:var(--text3);pointer-events:none;z-index:1}
.iw input{display:block;width:100%;padding:9px 12px 9px 34px;background:var(--bg3);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:13px;font-family:inherit;outline:none;transition:border .15s}
.iw input.htog{padding-right:38px}
.iw input:focus{border-color:var(--accent)}
.iw .tog{position:absolute;right:6px;top:50%;transform:translateY(-50%);background:transparent;border:none;cursor:pointer;color:var(--text3);font-size:17px;padding:3px 5px;z-index:2;line-height:1;display:inline-flex;align-items:center}
.iw .tog:hover{color:var(--text)}
/* hint */
.hint{font-size:11px;color:var(--text3);text-align:center;display:flex;align-items:center;justify-content:center;gap:5px;padding:8px 0;margin-bottom:10px;background:var(--bg3);border-radius:8px}
/* submit */
.lbtn{display:flex;align-items:center;justify-content:center;gap:7px;width:100%;padding:11px;background:var(--accent);border:none;border-radius:9px;color:#fff;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;margin-top:4px;transition:background .15s}
.lbtn:hover{background:var(--accent2,#7c3aed)}
.lfoot{margin-top:16px;padding-top:14px;border-top:1px solid var(--border);font-size:10px;color:var(--text3);text-align:center}
</style>
</head>
<body>

<div class="lc">
  <div class="lc-logo">
    <div class="lc-icon">🎮</div>
    <div class="lc-title"><?= htmlspecialchars(APP_NAME) ?></div>
    <div class="lc-sub">Sistem Manajemen Rental PS</div>
  </div>

  <?php if (!empty($_SESSION['error'])): ?>
  <div class="flash flash-err">
    <i class="ti ti-alert-circle"></i>
    <?= htmlspecialchars($_SESSION['error']) ?>
  </div>
  <?php unset($_SESSION['error']); endif; ?>

  <!-- Tab switch -->
  <div class="tabs">
    <button type="button" class="tab on" id="tab-admin" onclick="switchTab('admin')">
      <i class="ti ti-shield-lock"></i> Admin
    </button>
    <button type="button" class="tab" id="tab-member" onclick="switchTab('member')">
      <i class="ti ti-users"></i> Member
    </button>
  </div>

  <!-- ── FORM ADMIN ── -->
  <form method="POST" action="/rental_ps/login" id="form-admin">
    <input type="hidden" name="role" value="admin">

    <div class="fg">
      <label>Email Admin</label>
      <div class="iw">
        <i class="ti ti-mail ii"></i>
        <input type="email" name="email"
               placeholder="admin@gamezone.com" required autocomplete="email">
      </div>
    </div>

    <div class="fg">
      <label>Password</label>
      <div class="iw">
        <i class="ti ti-lock ii"></i>
        <input type="password" name="password" id="pw-input" class="htog"
               placeholder="••••••••" required autocomplete="current-password">
        <button type="button" class="tog" id="pw-btn" onclick="togglePw()" title="Lihat password">
          <i class="ti ti-eye" id="pw-icon"></i>
        </button>
      </div>
    </div>

    <button type="submit" class="lbtn">
      Masuk sebagai Admin <i class="ti ti-arrow-right"></i>
    </button>
  </form>

  <!-- ── FORM MEMBER ── -->
  <form method="POST" action="/rental_ps/login" id="form-member" style="display:none">
    <input type="hidden" name="role" value="member">

    <div class="fg">
      <label>Email Member</label>
      <div class="iw">
        <i class="ti ti-mail ii"></i>
        <input type="email" name="email"
               placeholder="email@member.com" required autocomplete="email">
      </div>
    </div>

    <div class="hint">
      <i class="ti ti-sparkles"></i>
      Member masuk langsung tanpa password
    </div>

    <button type="submit" class="lbtn">
      Masuk sebagai Member <i class="ti ti-arrow-right"></i>
    </button>
  </form>

  <div class="lfoot">
    Default admin: admin@gamezone.com / admin123
  </div>
</div>

<script>
function switchTab(role) {
  var isAdmin = (role === 'admin');
  document.getElementById('tab-admin').classList.toggle('on', isAdmin);
  document.getElementById('tab-member').classList.toggle('on', !isAdmin);
  document.getElementById('form-admin').style.display  = isAdmin  ? 'block' : 'none';
  document.getElementById('form-member').style.display = !isAdmin ? 'block' : 'none';
}

function togglePw() {
  var inp = document.getElementById('pw-input');
  var ico = document.getElementById('pw-icon');
  var isHidden = (inp.type === 'password');
  inp.type          = isHidden ? 'text'       : 'password';
  ico.className     = isHidden ? 'ti ti-eye-off' : 'ti ti-eye';
}
</script>
</body>
</html>
