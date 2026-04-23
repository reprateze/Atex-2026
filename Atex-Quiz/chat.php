<?php
session_start();

$tipo = $_POST['tipo'] ?? 'aluno';

/* ===== MESMO LOADENV DO GERAR ===== */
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

/* ===== API KEY IGUAL AO GERAR ===== */
$apiKey = $_ENV['GROQ_API_KEY'] ?? getenv('GROQ_API_KEY') ?? '';

if ($apiKey === '') {
    echo "Erro: API KEY não encontrada.";
    exit;
}

/* ===== PERGUNTA ===== */
$pergunta = $_POST['pergunta'] ?? '';

if (!$pergunta) {
    echo "Pergunta vazia.";
    exit;
}

/* ===== PROMPT ===== */
/* ===== PROMPT DINÂMICO ===== */
if ($tipo === 'professor') {

    $prompt = "
    Você é um assistente para professores no sistema Quiz Simpat.IA.

    Sua função é ajudar o professor a usar o sistema.

    Você deve:
    - Explicar como cadastrar disciplinas
    - Explicar como organizar conteúdos
    - Explicar como o sistema gera questões
    - Ajudar a entender o desempenho dos alunos
    - Dar sugestões de uso pedagógico

    REGRAS:
    - NÃO responda perguntas de conteúdo acadêmico
    - Se perguntarem conteúdo, diga:
      'Eu ajudo apenas com o uso do sistema 😊'

    Seja claro, direto e profissional.

    Pergunta:
    $pergunta
    ";

} else {

    $prompt = "
    Você é um assistente do sistema Quiz Simpat.IA.

    Sua função é ajudar o aluno a usar o sistema.

    Você deve:
    - Explicar como funciona o gerador de questões
    - Explicar níveis (fundamental, médio, superior)
    - Sugerir quantidade de questões
    - Dar dicas de estudo

    REGRAS:
    - NÃO responda perguntas de conteúdo acadêmico
    - Se perguntarem conteúdo, diga:
      'Eu ajudo apenas com dúvidas sobre como usar o sistema 😊'

    Seja claro, direto e didático.

    Pergunta:
    $pergunta
    ";
}

/* ===== REQUISIÇÃO IGUAL AO GERAR ===== */
$dados = [
  'model' => 'llama-3.3-70b-versatile',
  'messages' => [
    [
      'role'=>'system',
      'content'=>'Tutor acadêmico. Responda apenas dúvidas de estudo.'
    ],
    [
      'role'=>'user',
      'content'=>$prompt
    ],
  ],
  'temperature' => 0.7,
];

$ch = curl_init("https://api.groq.com/openai/v1/chat/completions");

curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER     => [
      "Content-Type: application/json",
      "Authorization: Bearer $apiKey",
  ],
  CURLOPT_POST           => true,
  CURLOPT_POSTFIELDS     => json_encode($dados),
  CURLOPT_TIMEOUT        => 30,
]);

$resposta = curl_exec($ch);

if ($resposta === false) {
    echo "Erro CURL: " . curl_error($ch);
    exit;
}

curl_close($ch);

$data = json_decode($resposta, true);

/* ===== RESPOSTA ===== */
if (isset($data['choices'][0]['message']['content'])) {
    echo $data['choices'][0]['message']['content'];
} else {
    echo "Erro API: " . json_encode($data);
}