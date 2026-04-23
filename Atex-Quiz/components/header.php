<?php
// components/header.php

// helper simples p/ escapar
if (!function_exists('e')) {
  function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

/**
 * Renderiza o header padronizado.
 *
 * IMPORTANTE: inclua o CSS no <head> da página:
 *   <link rel="stylesheet" href="/components/header.css">
 *
 * @param array $opts
 *  - home:      link do logo (default: '/index.php')
 *  - logo:      src do logo (default: '/Imagens/SimpatiaBranco.png')
 *  - logout:    action do form de logout (default: '/logout.php')
 *  - user:      nome no "Olá," (default: $_SESSION['usuario_nome'] ou 'Aluno')
 *  - show_user: bool mostrar saudação (default: true)
 *  - spacer:    bool imprime <div class="app-header-spacer"> (default: true)
 *  - extra_class: classes extras no <header> (default: '')
 */
function app_header(array $opts = []): void {
  $home        = $opts['home']        ?? '/index.php';
  $logo        = $opts['logo']        ?? '/Imagens/SimpatiaBranco.png';
  $logout      = $opts['logout']      ?? '/logout.php';
  // 🔹 Aqui é onde estava o problema: agora usa 'usuario_nome'
  $user        = $opts['user']        ?? ($_SESSION['usuario_nome'] ?? 'Aluno');
  $show_user   = array_key_exists('show_user', $opts) ? (bool)$opts['show_user'] : true;
  $spacer      = array_key_exists('spacer', $opts) ? (bool)$opts['spacer'] : true;
  $extra_class = trim($opts['extra_class'] ?? '');

  echo '<header class="app-main-header'.($extra_class ? ' '.e($extra_class) : '').'">';
  echo   '<a href="'.e($home).'" class="app-header__logo-link" aria-label="Voltar para a página inicial" title="Início">';
  echo     '<img src="'.e($logo).'" alt="SIMPAT ia" class="app-header__logo">';
  echo   '</a>';
  echo   '<div class="app-header__right">';
  if ($show_user) {
    echo   '<span class="app-header__hello">Olá, '.e($user).'</span>';
  }
  echo     '<form action="'.e($logout).'" method="post" class="app-header__logout-form">';
  echo       '<button type="submit" class="app-header__logout-btn">Sair</button>';
  echo     '</form>';
  echo   '</div>';
  echo '</header>';

  if ($spacer) {
    echo '<div class="app-header-spacer" aria-hidden="true"></div>';
  }
}
