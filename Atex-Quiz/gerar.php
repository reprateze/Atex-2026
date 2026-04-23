<?php
session_start();

function loadEnv(string $path): void {
    if (!is_file($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        [$name, $value] = array_pad(explode('=', $line, 2), 2, '');
        $name  = trim($name);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        putenv("$name=$value");
        $_ENV[$name] = $_SERVER[$name] = $value;
    }
}
loadEnv(__DIR__.'/.env');

$apiKey = $_ENV['GROQ_API_KEY'] ?? getenv('GROQ_API_KEY') ?? '';
if ($apiKey === '') {
    http_response_code(500);
    die('Configuração inválida: defina GROQ_API_KEY no arquivo .env.');
}

// tema vindo do form (ou padrão antigo)
$tema = $_POST['tema'] ?? 'História do Brasil';

/* ==================== SLUG / ARQUIVOS ==================== */

/**
 * Mesmo slug usado no painel do professor
 */
function slug_disciplina($nome){
    $nome = trim((string)$nome);

    if (function_exists('mb_strtolower')) {
        $nome = mb_strtolower($nome, 'UTF-8');
    } else {
        $nome = strtolower($nome);
    }

    $nome = strtr($nome, [
        'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
        'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ï' => 'i',
        'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ü' => 'u',
        'ç' => 'c',
        'Á' => 'a', 'À' => 'a', 'Ã' => 'a', 'Â' => 'a', 'Ä' => 'a',
        'É' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'Í' => 'i', 'Ï' => 'i',
        'Ó' => 'o', 'Õ' => 'o', 'Ô' => 'o', 'Ö' => 'o',
        'Ú' => 'u', 'Ü' => 'u',
        'Ç' => 'c',
    ]);

    $slug = preg_replace('/[^a-z0-9]+/', '_', $nome);
    $slug = preg_replace('/_+/', '_', $slug);
    return trim($slug, '_');
}

/**
 * Limpa texto bruto (PDF, etc.) para usar no prompt.
 */
function limpa_conteudo_arquivo(string $texto, int $limite = 12000): string {
    if (function_exists('mb_convert_encoding')) {
        $texto = @mb_convert_encoding($texto, 'UTF-8', 'UTF-8, ISO-8859-1, ASCII');
    } elseif (function_exists('iconv')) {
        $texto = @iconv('UTF-8', 'UTF-8//IGNORE', $texto);
    }

    $texto = preg_replace('/[[:^print:]\r\n\t]+/', ' ', $texto);
    $texto = preg_replace('/\s+/', ' ', $texto);

    if (function_exists('mb_substr')) {
        $texto = mb_substr($texto, 0, $limite, 'UTF-8');
    } else {
        $texto = substr($texto, 0, $limite);
    }

    return trim($texto);
}

/**
 * Extrai texto de um arquivo. Se for PDF e tiver pdftotext, usa. Senão, cai pro binário.
 */
function extrai_texto_arquivo(string $caminho, int $limite = 12000): string {
    $ext = strtolower(pathinfo($caminho, PATHINFO_EXTENSION));
    $texto = '';

    if ($ext === 'pdf') {
        $cmd = 'pdftotext -layout -enc UTF-8 ' . escapeshellarg($caminho) . ' - 2>/dev/null';
        $out = @shell_exec($cmd);
        if (is_string($out) && trim($out) !== '') {
            $texto = $out;
        }
    }

    if ($texto === '') {
        $bin = @file_get_contents($caminho);
        if ($bin === false) return '';
        $texto = $bin;
    }

    return limpa_conteudo_arquivo($texto, $limite);
}

/**
 * Tentar carregar arquivos em:
 * /professor/uploads/SLUG_DA_MATERIA
 */
$materiaRaw = $_POST['materia'] ?? '';
$materiaRaw = trim((string)$materiaRaw);

// se não veio "materia", usa o próprio tema como base
if ($materiaRaw === '' && $tema !== '') {
    $materiaRaw = $tema;
}

$materiaSlug = slug_disciplina($materiaRaw);

$conteudoBase = '';
if ($materiaSlug !== '') {
    $pastaMateria = __DIR__ . "/professor/uploads/" . $materiaSlug;

    if (is_dir($pastaMateria)) {
        $arquivos = array_values(array_diff(scandir($pastaMateria), ['.', '..']));

        $limiteRestante = 12000;
        foreach ($arquivos as $nomeArq) {
            $caminho = $pastaMateria . '/' . $nomeArq;
            if (!is_file($caminho) || !is_readable($caminho)) continue;

            $textoLimpo = extrai_texto_arquivo($caminho, $limiteRestante);
            if ($textoLimpo === '') continue;

            $conteudoBase .= ($conteudoBase !== '' ? "\n\n---\n\n" : '') . $textoLimpo;
            $limiteRestante -= strlen($textoLimpo);
            if ($limiteRestante <= 0) break;
        }
    }
}

$contextoArquivo = '';
$temaEfetivo = '';

if ($conteudoBase !== '') {

    $temaEfetivo = "OS CONTEÚDOS, CONCEITOS E EXEMPLOS DESCRITOS NO TEXTO DA MATÉRIA ACIMA. IGNORE COMPLETAMENTE QUALQUER OUTRO TEMA (como História do Brasil, Matemática etc.).";

    $contextoArquivo = <<<CTX

IMPORTANTE (SOBRE O TEXTO DA MATÉRIA ACIMA):
- Você DEVE considerar que o texto abaixo é um material de estudo da disciplina do aluno (por exemplo, Redes de Computadores, DNS, etc.).
- Gere questões APENAS sobre os ASSUNTOS DA DISCIPLINA presentes no texto (conceitos, definições, exemplos, aplicações).
- IGNORE completamente qualquer tema externo que apareça fora desse texto (por exemplo, "História do Brasil", "Matemática", etc.).
- EVITE perguntas metalinguísticas como:
  * "qual é o formato do conteúdo?"
  * "sobre o que é o texto?"
  * "o que podemos concluir sobre o conteúdo fornecido?"
- Caso, ainda assim, você crie alguma pergunta que mencione "o texto", "o trecho acima" ou algo semelhante,
  ENTÃO você DEVE incluir na própria pergunta UM TRECHO CURTO (até ~40 palavras) retirado do conteúdo,
  entre aspas, por exemplo:
  "Trecho: '...'. Com base nesse trecho, qual é o objetivo do texto?"
- As perguntas devem avaliar o conhecimento da matéria (ex.: redes, DNS, protocolos, topologias...), usando o texto apenas como FONTE.
- NÃO invente fatos que não estejam presentes no texto.

CONTEÚDO DA MATÉRIA (TEXTO BASE):
\"\"\"
{$conteudoBase}
\"\"\"

CTX;

} else {
    // SEM PDF → volta a usar tema/disciplina normalmente
    $temaEfetivo = $materiaRaw !== '' ? $materiaRaw : $tema;
}

/* ==================== NÍVEL / DIFICULDADE ==================== */

function norm(string $s): string {
  $s = trim($s);
  if ($s === '') return '';
  $s = mb_strtolower($s, 'UTF-8');
  $s = strtr($s, [
    'á'=>'a','à'=>'a','ã'=>'a','â'=>'a',
    'é'=>'e','ê'=>'e',
    'í'=>'i',
    'ó'=>'o','õ'=>'o','ô'=>'o',
    'ú'=>'u',
    'ç'=>'c'
  ]);
  return $s;
}

function rotuloNivel(string $n): string {
  return [
    'fundamental' => 'Fundamental',
    'medio'       => 'Médio',
    'superior'    => 'Superior',
  ][$n] ?? 'Médio';
}

/**
 * Buscar período da matéria no BD quando NÃO tiver PDF.
 */
$periodoFaculdade = null;

if ($conteudoBase === '') {
    require_once __DIR__ . '/conexao.php';

    $materiaIdPost = isset($_POST['materia_id']) ? (int)$_POST['materia_id'] : 0;

    try {
        if ($materiaIdPost > 0) {
            $st = $pdo->prepare("SELECT periodo FROM materias WHERE id = ? LIMIT 1");
            $st->execute([$materiaIdPost]);
        } else {
            // fallback: busca pelo nome da disciplina
            $nomeBusca = $materiaRaw !== '' ? $materiaRaw : $tema;
            $st = $pdo->prepare("SELECT periodo FROM materias WHERE nome = ? LIMIT 1");
            $st->execute([$nomeBusca]);
        }
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row && isset($row['periodo'])) {
            $periodoFaculdade = (int)$row['periodo'];
        }
    } catch (Exception $e) {
        $periodoFaculdade = null; // se der erro, segue fluxo normal
    }
}

$escolaridade = null;

/*
 * NOVO COMPORTAMENTO:
 * - Se a matéria tem período na tabela, consideramos que é SEMPRE nível superior.
 *   (Todo conteúdo é de faculdade; a variação de dificuldade fica por conta do período no prompt.)
 */
if ($periodoFaculdade !== null) {
    $escolaridade = 'superior';
} else {
    // Caso não tenha período, mantém lógica antiga (vindo do form)
    $escolaridade = $_POST['escolaridade'] ?? ($_POST['nivel'] ?? '');
    $escolaridade = norm((string)$escolaridade);

    $map = [
      'facil'      => 'fundamental',
      'facil '     => 'fundamental',
      'fundamental'=> 'fundamental',
      'medio'      => 'medio',
      'médio'      => 'medio',
      'dificil'    => 'superior',
      'dificil '   => 'superior',
      'difícil'    => 'superior',
      'superior'   => 'superior',
    ];
    $escolaridade = $map[$escolaridade] ?? 'medio';
}

$permitidos = ['fundamental','medio','superior'];
if (!in_array($escolaridade, $permitidos, true)) {
  $escolaridade = 'medio';
}
$nivelRotulo = rotuloNivel($escolaridade);

$qtdRaw = $_POST['quantidade'] ?? null;
if ($qtdRaw === null || !preg_match('/^\d+$/', (string)$qtdRaw)) {
    http_response_code(400);
    die('Quantidade inválida. Informe um número inteiro entre 1 e 20.');
}
$qtd = max(1, min(20, (int)$qtdRaw));

$_SESSION['tema'] = $tema;
$_SESSION['nivel_escolhido'] = $escolaridade;
$_SESSION['nivel_rotulo']    = $nivelRotulo;

/* ==================== REGRAS POR NÍVEL ==================== */

$infoPeriodo = '';
if ($periodoFaculdade !== null) {
    $infoPeriodo = "\nContexto adicional: esta disciplina é do {$periodoFaculdade}º período de um curso de graduação. Ajuste a profundidade das questões para alunos desse estágio da faculdade.\n";
}

switch ($escolaridade) {
    case 'fundamental':
        $regras = <<<R
Nível: FUNDAMENTAL (equivalente a conteúdo bem introdutório).
Crie perguntas MUITO simples de múltipla escolha sobre o conteúdo indicado,
com frases curtas e vocabulário bem acessível.

Se houver um texto ou material fornecido (como o conteúdo da disciplina),
faça perguntas de compreensão básica sobre a matéria, por exemplo:
- o que é o conceito X?
- para que serve Y?
- qual alternativa descreve corretamente Z?

Evite termos técnicos muito avançados, fórmulas complexas e linguagem formal demais.
R;
        break;

    case 'medio':
        $regras = <<<R
Nível: ENSINO MÉDIO / FACULDADE INTERMEDIÁRIO
Crie perguntas de dificuldade média, exigindo raciocínio, interpretação de texto e
aplicação de conceitos principais da disciplina.
Evite conteúdos extremamente avançados (pesquisa científica profunda, demonstrações formais longas, etc.).
R;
        break;

    default:
        $regras = <<<R
Nível: ENSINO SUPERIOR (avançado na graduação)
Crie perguntas com raciocínio mais elaborado, porém ainda objetivas.
Use interpretação de dados, análise de conceitos, situações-problema e modelagem elementar
apropriadas a alunos de faculdade.
R;
        break;
}

// anexa informação explícita sobre o período, se existir
if ($infoPeriodo !== '') {
    $regras .= $infoPeriodo;
}

/* ==================== PROMPT FINAL ==================== */

$prompt = <<<TXT
Você é um gerador de questões. O nível escolhido é "{$escolaridade}".

Gere exatamente {$qtd} questões de múltipla escolha sobre "{$temaEfetivo}" ADEQUADAS ao nível "{$escolaridade}".
Se for mencionado que a disciplina está em um certo período da faculdade, interprete esse período
como o semestre do curso de graduação (1º, 2º, 3º período etc.) e ajuste a profundidade das questões
para alunos desse estágio.

Siga as regras abaixo com rigor:

{$regras}

{$contextoArquivo}

REGRAS IMPORTANTES SOBRE O CONTEÚDO:
- SE UM TEXTO DE MATÉRIA FOI FORNECIDO ACIMA, VOCÊ DEVE IGNORAR COMPLETAMENTE QUALQUER OUTRO TEMA (como "História do Brasil") E GERAR QUESTÕES APENAS SOBRE OS CONCEITOS DA MATÉRIA PRESENTES NESSE TEXTO.
- Evite perguntas metalinguísticas (sobre o próprio texto ou seu formato). Prefira perguntas sobre a disciplina: definições, aplicações, exemplos, causas, consequências, etc.
- Se ainda assim criar uma pergunta que faça referência explícita ao "texto" ou a um "trecho", inclua NA PRÓPRIA PERGUNTA um pequeno trecho literal do conteúdo (até ~40 palavras) entre aspas, que sirva de base para o aluno responder.
- Se nenhum conteúdo de matéria tiver sido fornecido, use apenas seus conhecimentos gerais sobre o tema/disciplina: "{$temaEfetivo}".

RESTRIÇÕES GERAIS:
- NUNCA extrapole o nível definido.
- Mantenha a linguagem compatível com o nível selecionado.
- Saída deve ser APENAS um ARRAY JSON VÁLIDO, sem markdown, sem comentários, sem texto fora do JSON.

RESTRIÇÃO DE VARIEDADE:
- Cada questão deve abordar um conceito DIFERENTE do conteúdo.
- É PROIBIDO repetir perguntas que tenham essencialmente a mesma resposta, mesmo que com palavras diferentes.
- Antes de gerar uma questão, compare mentalmente com as anteriores e assegure-se de que o foco conceitual é distinto.
- Exemplos de repetição proibida:
  * “Qual é o objetivo da camada de transporte?”
  * “Qual é a principal função da camada de transporte?”
  * “Por que a camada de transporte é importante?”
  Todas falam da mesma coisa, então só uma deve existir.


Cada item deve seguir exatamente este formato:

{
  "pergunta": "texto da pergunta",
  "alternativas": ["op1","op2","op3","op4"],
  "resposta_correta": 0,
  "resposta_correta_texto": "(repita uma das alternativas)",
  "justificativa_correta": "por que está certa",
  "justificativas_alternativas": [
    "explique a alternativa 0",
    "explique a alternativa 1",
    "explique a alternativa 2",
    "explique a alternativa 3"
  ]
}
TXT;

$model = $_POST['modelo'] ?? 'llama-3.3-70b-versatile';
$url   = "https://api.groq.com/openai/v1/chat/completions";
$maxTokens = min(3500, 220*$qtd + 400);

$dados = [
  'model' => $model,
  'messages' => [
    [
        'role'=>'system',
        'content'=>'Você deve OBEDECER ESTRITAMENTE ao nível pedido (fundamental/medio/superior). Se houver um conteúdo de matéria no prompt (texto da disciplina), você deve IGNORAR COMPLETAMENTE o campo "tema" e gerar questões SOMENTE sobre os conceitos presentes nesse conteúdo, sem inventar informações externas. Considere também o período da faculdade (semestre) quando ele for mencionado. Responda APENAS com JSON válido, sem markdown, sem comentários.'
    ],
    ['role'=>'user','content'=>$prompt],
  ],
  'temperature' => 0.2,
  'max_tokens'  => $maxTokens,
];

$jsonDados = json_encode($dados, JSON_UNESCAPED_UNICODE);
if ($jsonDados === false) {
    http_response_code(500);
    die('Falha ao preparar requisição para a IA (erro ao montar JSON): '.json_last_error_msg());
}

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER     => [
      "Content-Type: application/json",
      "Authorization: Bearer $apiKey",
  ],
  CURLOPT_POST           => true,
  CURLOPT_POSTFIELDS     => $jsonDados,
  CURLOPT_TIMEOUT        => 45,
  CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4
]);
$resposta = curl_exec($ch);
if ($resposta === false) die("Erro na API: ".curl_error($ch));
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($httpCode < 200 || $httpCode >= 300) {
  http_response_code($httpCode);
  die("Erro ao gerar questões:<pre>".htmlspecialchars($resposta)."</pre>");
}

/* ==================== PÓS-PROCESSAMENTO ==================== */

$resultado = json_decode($resposta, true);
$raw = trim((string)($resultado['choices'][0]['message']['content'] ?? ''));
$raw = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $raw);
$questoes = json_decode($raw, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
if (!is_array($questoes)) {
    if (preg_match('/\[\s*{[\s\S]*}\s*\]/m', $raw, $m)) {
        $questoes = json_decode($m[0], true);
    }
}
if (!is_array($questoes)) $questoes = [];

foreach ($questoes as &$q) {
    if (isset($q['resposta_correta'])) {
        $idx = (int)$q['resposta_correta'];
        if ($idx >= 1 && $idx <= 4) $q['resposta_correta'] = $idx - 1;
    }
    $corretaTexto = trim($q['resposta_correta_texto'] ?? '');
    if (!empty($corretaTexto) && isset($q['alternativas'])) {
        foreach ($q['alternativas'] as $i => $alt) {
            if (strcasecmp(trim($alt), $corretaTexto) === 0) {
                $q['resposta_correta'] = $i;
                break;
            }
        }
    }
}
unset($q);

function saneiaQuestao(array $q, int $idx): array {
    $perg = trim((string)($q['pergunta'] ?? 'Pergunta '.($idx+1)));
    $alts = array_values(array_map(fn($a)=>trim((string)$a), $q['alternativas'] ?? []));
    for ($i=count($alts); $i<4; $i++) $alts[] = chr(65+$i);
    if (count($alts)>4) $alts = array_slice($alts,0,4);
    $q['pergunta']=$perg; $q['alternativas']=$alts;
    return $q;
}

if (count($questoes)>$qtd) $questoes=array_slice($questoes,0,$qtd);
while (count($questoes)<$qtd) {
    $i=count($questoes);
    $questoes[]=[
        "pergunta"=>"Pergunta ".($i+1),
        "alternativas"=>["A","B","C","D"],
        "resposta_correta"=>0,
        "resposta_correta_texto"=>"A",
        "justificativa_correta"=>"",
        "justificativas_alternativas"=>["","","",""]
    ];
}
foreach ($questoes as $i=>$q) $questoes[$i]=saneiaQuestao($q,$i);

foreach ($questoes as &$q) {
    $idx=(int)($q['resposta_correta']??0);
    $q['resposta_correta_normalizada']=($idx>=0&&$idx<=3)?$idx:0;
}
unset($q);

$_SESSION['quiz']=$questoes;
$quiz=$questoes;

function e($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste da Prova</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --azul-principal: #006FFF;
            --primary: #4f46e5;
            --secondary: #10b981;
            --light: #f9fafb;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-800: #1f2937;
            --white: #ffffff;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --radius: 12px;
            --radius-sm: 8px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f4ff 0%, #e6f0ff 100%);
            color: var(--gray-800);
            min-height: 100vh;
            line-height: 1.6;
        }

        .header { background: var(--azul-principal); box-shadow: var(--shadow); padding: 1.2rem 2rem; position: sticky; top: 0; z-index: 100; display: flex; align-items: center; justify-content: space-between; }
        .logo-container { display: flex; align-items: center; gap: 1rem; }
        .quiz-logo { height: 45px; width: auto; }
        .quiz-bola { position: absolute; top: 83%; right: 2%; transform: translateY(-100%); width: 60px; height: auto; z-index: 3; }

        .container { max-width: 800px; margin: 2rem auto; padding: 2rem; background: var(--white); border-radius: var(--radius); box-shadow: var(--shadow); }

        .quiz-title { text-align: center; margin-bottom: 2rem; color: var(--primary); font-size: 2rem; font-weight: 700; position: relative; padding-bottom: 0.75rem; }
        .quiz-title::after { content: ''; position: absolute; bottom: 0; left: 50%; transform: translateX(-50%); width: 80px; height: 4px; background: linear-gradient(to right, var(--primary), var(--secondary)); border-radius: 2px; }

        .questao { margin-bottom: 2rem; padding: 1.5rem; background: var(--light); border-radius: var(--radius-sm); transition: all 0.3s ease; }
        .questao:hover { transform: translateY(-2px); box-shadow: var(--shadow-sm); }
        .questao p { font-size: 1.1rem; font-weight: 600; margin-bottom: 1.25rem; color: var(--gray-800); }
        .questao input[type="radio"] { display: none; }
        .questao label { display: flex; align-items: center; gap: 0.75rem; margin: 0.6rem 0; padding: 1rem 1.25rem; border: 2px solid var(--gray-200); border-radius: var(--radius-sm); cursor: pointer; transition: all 0.2s ease; background: var(--white); position: relative; }
        .questao label:hover { border-color: var(--primary); background: rgba(79, 70, 229, 0.03); }
        .questao label::before { content: ""; display: inline-block; width: 20px; height: 20px; border: 2px solid var(--gray-300); border-radius: 50%; box-sizing: border-box; transition: all 0.2s ease; flex-shrink: 0; }
        .questao input[type="radio"]:checked + label::before { border-color: var(--primary); background: var(--primary); box-shadow: inset 0 0 0 3px var(--white); }
        .questao input[type="radio"]:checked + label { border-color: var(--primary); background: rgba(79, 70, 229, 0.05); }

        .btn-submit { display: block; width: 40%; padding: 1rem 2rem; background: linear-gradient(180deg, #370199 0%, #370199 100%); color: #DBE9FC; border: none; border-radius: var(--radius-sm); font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; margin-top: 1.5rem; box-shadow: var(--shadow); }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: var(--shadow-lg); }
        .btn-submit:active { transform: translateY(0); }

        @media (max-width: 768px) {
            .header { padding: 1rem; }
            .container { margin: 1rem; padding: 1.5rem; }
            .quiz-title { font-size: 1.75rem; }
            .questao { padding: 1.25rem; }
        }
        @media (max-width: 480px) {
            .quiz-logo { height: 35px; }
            .quiz-title { font-size: 1.5rem; }
            .questao p { font-size: 1rem; }
            .questao label { padding: 0.75rem 1rem; font-size: 0.95rem; }
            .btn-submit { padding: 0.875rem 1.5rem; font-size: 1rem; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo-container">
            <img src="Imagens/SimpatiaBranco.png" alt="Quiz Simpat.IA" class="quiz-logo" />
            <img src="Imagens/LogoBolaUnifenas.png" alt="Logo Bola" class="quiz-bola" />
        </div>
    </header>

    <div class="container">
        <h2 class="quiz-title">TESTE SEUS CONHECIMENTOS</h2>
        
        <form method="POST" action="resultado.php">
            <?php foreach ($quiz as $i => $q): ?>
            <div class="questao">
                <p><strong><?= ($i+1) ?>. <?= e($q['pergunta']) ?></strong></p>
                
                <?php foreach ($q['alternativas'] as $j => $alt): ?>
                <input type="radio" id="resposta<?= $i ?>_<?= $j ?>" name="resposta[<?= $i ?>]" value="<?= $j ?>">
                <label for="resposta<?= $i ?>_<?= $j ?>">
                    <?= e($alt) ?>
                </label>
                <?php endforeach; ?>
                
                <input type="hidden" name="correta[<?= $i ?>]" value="<?= $q['resposta_correta_normalizada'] ?>">
            </div>
            <?php endforeach; ?>

            <input type="hidden" name="nivel_escolhido" value="<?= e($escolaridade) ?>">
            <input type="hidden" name="nivel_rotulo" value="<?= e($nivelRotulo) ?>">
            <input type="hidden" name="tema" value="<?= e($tema) ?>">

            <button type="submit" class="btn-submit">Enviar Respostas</button>
        </form>
    </div>
</body>
</html>
