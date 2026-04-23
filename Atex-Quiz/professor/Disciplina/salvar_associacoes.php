<?php
require '../../conexao.php';

$payload = json_decode(file_get_contents('php://input'), true);
$materia_id = isset($payload['materia_id']) ? (int)$payload['materia_id'] : 0;
$alunos = isset($payload['alunos']) && is_array($payload['alunos']) ? $payload['alunos'] : [];

if (!$materia_id) {
  http_response_code(400);
  echo 'ID da matéria inválido';
  exit;
}

try {
  $pdo->beginTransaction();

  // limpa vínculos antigos
  $del = $pdo->prepare("DELETE FROM aluno_materias WHERE materia_id = ?");
  $del->execute([$materia_id]);

  // regrava vínculos atuais
  if (!empty($alunos)) {
    $ins = $pdo->prepare("INSERT INTO aluno_materias (aluno_id, materia_id) VALUES (?, ?)");
    foreach ($alunos as $aluno_id) {
      $ins->execute([ (int)$aluno_id, $materia_id ]);
    }
  }

  $pdo->commit();
  echo 'Associações salvas com sucesso!';
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo 'Erro ao salvar: ' . $e->getMessage();
}
