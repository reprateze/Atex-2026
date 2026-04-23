<?php session_start();
require __DIR__ . '/../components/header.php';
// Mock do quiz - para teste de CSS/layout
$quiz = [
    [
        "pergunta" => "Qual a capital da França?",
        "alternativas" => ["Paris", "Roma", "Berlim", "Londres"],
        "resposta_correta_normalizada" => 0,
        "justificativa_correta" => "Paris é a capital da França."
    ],
    [
        "pergunta" => "Quanto é 2 + 2?",
        "alternativas" => ["3", "4", "5", "22"],
        "resposta_correta_normalizada" => 1,
        "justificativa_correta" => "2 + 2 = 4."
    ],
    [
        "pergunta" => "Qual é a cor do céu em um dia claro?",
        "alternativas" => ["Azul", "Verde", "Amarelo", "Vermelho"],
        "resposta_correta_normalizada" => 0,
        "justificativa_correta" => "Em dias claros, o céu é azul."
    ]
];
$_SESSION['quiz'] = $quiz;
function e($s){ 
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); 
}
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
            --azul-fundo: #3367af;
            --roxo-principal: #370199;
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --secondary: #10b981;
            --light: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
            --white: #ffffff;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --radius: 12px;
            --radius-sm: 8px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f4ff 0%, #e6f0ff 100%);
            color: var(--gray-800);
            min-height: 100vh;
            padding: 0;
            margin: 0;
            line-height: 1.6;
        }

        /* Main container */
        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }

        /* Quiz title */
        .quiz-title {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--primary);
            font-size: 2rem;
            font-weight: 700;
            position: relative;
            padding-bottom: 0.75rem;
        }

        .quiz-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            border-radius: 2px;
        }

        /* Questions */
        .questao {
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--light);
            border-radius: var(--radius-sm);
            transition: all 0.3s ease;
        }

        .questao:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .questao p {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            color: var(--gray-800);
        }

        .questao input[type="radio"] {
            display: none;
        }

        .questao label {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin: 0.6rem 0;
            padding: 1rem 1.25rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: all 0.2s ease;
            background: var(--white);
            position: relative;
        }

        .questao label:hover {
            border-color: var(--primary);
            background: rgba(79, 70, 229, 0.03);
        }

        .questao label::before {
            content: "";
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid var(--gray-300);
            border-radius: 50%;
            box-sizing: border-box;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .questao input[type="radio"]:checked + label::before {
            border-color: var(--primary);
            background: var(--primary);
            box-shadow: inset 0 0 0 3px var(--white);
        }

        .questao input[type="radio"]:checked + label {
            border-color: var(--primary);
            background: rgba(79, 70, 229, 0.05);
        }

        /* Button */
        .btn-submit {
            display: block;
            width: 40%;
            padding: 1rem 2rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: var(--white);
            border: none;
            border-radius: var(--radius-sm);
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1.5rem;
            box-shadow: var(--shadow);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 1.5rem;
            
            margin-top: 3rem;
            
        }

        .footer-line {
            border: none;
            border-top: 1px dashed var(--gray-300);
            margin: 1rem auto;
            width: 100%;
        }

        .footer-preto {
            color: var(--gray-800);
            font-weight: 600;
        }

        .footer-cor {
            color: var(--gray-600);
        }

        /* Media queries */
        @media (max-width: 768px) {
            .header {
                padding: 1rem;
            }
            
            .logo-title {
                font-size: 1.25rem;
            }
            
            .container {
                margin: 1rem;
                padding: 1.5rem;
            }
            
            .quiz-title {
                font-size: 1.75rem;
            }
            
            .questao {
                padding: 1.25rem;
            }
        }

        @media (max-width: 480px) {
            .quiz-logo {
                height: 35px;
            }
            
            .logo-title {
                font-size: 1.1rem;
            }
            
            .quiz-title {
                font-size: 1.5rem;
            }
            
            .questao p {
                font-size: 1rem;
            }
            
            .questao label {
                padding: 0.75rem 1rem;
                font-size: 0.95rem;
            }
            
            .btn-submit {
                padding: 0.875rem 1.5rem;
                font-size: 1rem;
            }
            
            .footer {
                padding: 1rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
  <?php
  app_header([
    'home' => '/index.php',
    'logo' => '/Imagens/SimpatiaBranco.png',
    'logout' => '/logout.php',
  ]);
  ?>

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
            
            <button type="submit" class="btn-submit">Enviar Respostas</button>
        </form>
    </div>

</body>
</html>
