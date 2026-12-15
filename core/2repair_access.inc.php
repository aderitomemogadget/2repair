<?php
// A apresentacao e partilhada. Cada area mantem o seu token, destino e sessao.
function render2repairAccess(string $area, string $action, string $token): void
{
    $workshop = $area === 'rmas';
    $module = $workshop ? 'Gestão de RMAs' : 'Backoffice da loja';
    $art = $workshop ? 'oficina' : 'loja';
    $assets = '/layout/2repair/assets/access/';
    $version = filemtime(__DIR__ . '/..' . $assets . 'login.css');
    $error = isset($_GET['show_erro']) && in_array($_GET['show_erro'], ['1', '2', '3'], true);
    ?>
<!doctype html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="noindex,nofollow">
    <title><?= $module ?> · Iniciar sessão | 2repair</title>
    <link rel="icon" type="image/png" href="/files/icons/favicon-32x32.png">
    <link rel="stylesheet" href="<?= $assets ?>login.css?v=<?= $version ?>">
</head>
<body class="<?= $art ?>">
    <header>
        <img class="brand" src="/files/modulos_config_site/logo_top_stagexito661d25aebfd2220240415140342.png" alt="2repair" width="455" height="94">
        <a class="shop" href="/">Visitar loja
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>
        </a>
    </header>
    <main>
        <div class="visual" aria-hidden="true">
            <picture>
                <source media="(max-width: 760px)" srcset="<?= $assets . $art ?>-sm.webp">
                <img src="<?= $assets . $art ?>.webp" width="1254" height="1254" fetchpriority="high" alt="">
            </picture>
        </div>
        <section aria-labelledby="access-heading">
            <div class="module">
                <?php if ($workshop): ?>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 7a6 6 0 0 1-7.6 6L6 20.4a2.1 2.1 0 0 1-3-3L10.4 10A6 6 0 0 1 17 2.5L13 6.6l3.4 3.4 4.1-4.1c.3.2.5.7.5 1.1Z"/></svg>
                <?php else: ?>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10V8l2-5h14l2 5v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0ZM5 13v8h14v-8M9 21v-5h6v5M3 8h18"/></svg>
                <?php endif; ?>
                <?= $module ?>
            </div>
            <h1 id="access-heading">Iniciar sessão</h1>
            <?php if ($error): ?>
            <p class="error" role="alert">Não foi possível iniciar sessão. Verifique os dados de acesso e tente novamente.</p>
            <?php endif; ?>
            <form name="frm_login" id="frm_login" method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" enctype="application/x-www-form-urlencoded">
                <input type="hidden" name="seguranca_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                <label for="loginEmail">Utilizador</label>
                <div class="field">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 21v-1a6 6 0 0 1 6-5.5h3a6 6 0 0 1 6 5.5v1"/></svg>
                    <input type="text" name="login" id="loginEmail" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Nome de utilizador" required>
                </div>
                <label for="loginPass">Palavra-passe</label>
                <div class="field">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="12" rx="3"/><path d="M7 10V7a5 5 0 1 1 10 0v3M12 15v2"/></svg>
                    <input type="password" name="password" id="loginPass" autocomplete="current-password" placeholder="A sua palavra-passe" required>
                    <button class="reveal" type="button" aria-controls="loginPass" aria-label="Mostrar palavra-passe" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3 3l18 18"/></svg>
                    </button>
                </div>
                <button class="enter" type="submit" name="submit" value="Login">Entrar
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                </button>
            </form>
        </section>
    </main>
    <footer><span>© <?= date('Y') ?> 2repair</span><span class="rule"></span><span>Área reservada</span></footer>
    <script>
    (function () {
        const input = document.getElementById('loginPass');
        const toggle = document.querySelector('.reveal');
        toggle.hidden = false;
        toggle.addEventListener('click', function () {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-label', show ? 'Ocultar palavra-passe' : 'Mostrar palavra-passe');
        });
        if (window.matchMedia('(pointer: fine) and (min-width: 761px)').matches) {
            document.getElementById('loginEmail').focus({preventScroll: true});
        }
    })();
    </script>
</body>
</html>
    <?php
}
