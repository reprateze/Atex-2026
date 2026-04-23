<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado - Quiz Simpat.IA</title>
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
            --success-bg: #e8f6e8;
            --success-text: #166b1a;
            --error-bg: #fde7e7;
            --error-text: #a40000;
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

        /* Header */
        .header {
            background: var(--azul-fundo);
            box-shadow: var(--shadow);
            padding: 1.2rem 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .quiz-logo {
            height: 45px;
            width: auto;
        }
        
        .quiz-bola {
            position: absolute;
            top: 83%;
            right: 2%;
            transform: translateY(-100%);
            width: 60px;
            height: auto;
            z-index: 3;
        }

        .logo-title {
            color: var(--white);
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.025em;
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

        /* Result summary */
        .resumo {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--light);
            border-radius: var(--radius-sm);
            font-size: 1.2rem;
        }

        .resumo strong {
            color: var(--primary);
            font-size: 1.4rem;
        }

        /* Questions */
        .questao {
            margin-bottom: 2rem;
            padding: 0;
            background: var(--white);
            border-radius: var(--radius-sm);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
        }

        .questao:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .q-header {
            padding: 1rem 1.5rem;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .q-header.certa {
            background: var(--success-bg);
            color: var(--success-text);
            border-bottom: 1px solid #cfe9cf;
        }

        .q-header.errada {
            background: var(--error-bg);
            color: var(--error-text);
            border-bottom: 1px solid #f8cccc;
        }

        .q-body {
            padding: 1.5rem;
        }

        .pergunta {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            color: var(--gray-800);
        }

        .alt {
            display: flex;
            gap: 0.75rem;
            margin: 0.8rem 0;
            padding: 1rem 1.25rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-sm);
            transition: all 0.2s ease;
            background: var(--white);
            align-items: flex-start;
        }

        .alt.correta {
            border-color: #4caf50;
            background: #f2fbf2;
        }

        .alt.marcada.errada {
            border-color: #e53935;
            background: #fff6f6;
        }

        .chip {
            font-size: 0.78rem;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--gray-200);
            color: var(--gray-800);
            font-weight: 500;
        }

        .chip.marcada {
            background: #2196f3;
            color: var(--white);
        }

        .chip.correta {
            background: #4caf50;
            color: var(--white);
        }

        .just {
            font-size: 0.92rem;
            color: var(--gray-600);
            margin-top: 6px;
            line-height: 1.5;
        }

        /* Button */
        /* Button */
        .btn-submit {
            display: block;
            width: 30%;
            margin: 1.5rem auto 0 auto; /* centraliza horizontalmente e mantém o margin-top */
            padding: 1rem 2rem;
            background: linear-gradient(135deg, var(--roxo-principal) 0%, var(--primary-dark) 100%);
            color: var(--white);
            border: none;
            border-radius: var(--radius-sm);
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
            text-align: center;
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
            
            .q-body {
                padding: 1.25rem;
            }
            
            .btn-submit {
                width: 60%;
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
            
            .pergunta {
                font-size: 1rem;
            }
            
            .alt {
                padding: 0.75rem 1rem;
                font-size: 0.95rem;
            }
            
            .btn-submit {
                width: 80%;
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
    <header class="header">
        <div class="logo-container">
            <img src="Imagens/SimpatiaBranco.png" alt="Quiz Simpat.IA" class="quiz-logo" />
            <img src="Imagens/LogoBolaUnifenas.png" alt="Logo Bola" class="quiz-bola" />
        </div>
    </header>

    <div class="container">
        <h2 class="quiz-title">RESULTADO DO QUIZ</h2>
        
        <div class="resumo">
            Você acertou <strong>1</strong> de <strong>2</strong> questões.
        </div>

        <!-- Questão 1 -->
        <div class="questao">
            <div class="q-header errada">
                Resposta incorreta.
            </div>
            <div class="q-body">
                <p class="pergunta">1. Qual é a capital do Brasil?</p>
                
                <div class="alt marcada errada">
                    <div><span class="chip">A</span></div>
                    <div style="flex:1">
                        <div>Rio de Janeiro
                            <span class="chip marcada">sua escolha</span>
                        </div>
                        <div class="just">Rio não é mais a capital.</div>
                    </div>
                </div>
                
                <div class="alt correta">
                    <div><span class="chip">B</span></div>
                    <div style="flex:1">
                        <div>Brasília
                            <span class="chip correta">correta</span>
                        </div>
                        <div class="just">Brasília é a capital oficial.</div>
                    </div>
                </div>
                
                <div class="alt">
                    <div><span class="chip">C</span></div>
                    <div style="flex:1">
                        <div>São Paulo</div>
                        <div class="just">São Paulo é a maior cidade, mas não a capital.</div>
                    </div>
                </div>
                
                <div class="alt">
                    <div><span class="chip">D</span></div>
                    <div style="flex:1">
                        <div>Salvador</div>
                        <div class="just">Salvador foi a primeira capital histórica, mas não atualmente.</div>
                    </div>
                </div>
                
                <div class="just" style="margin-top:16px">
                    <span class="chip correta">Por que a resposta está correta</span>
                    <div style="margin-top:6px">Brasília é a capital do Brasil desde 1960.</div>
                </div>
            </div>
        </div>

        <!-- Questão 2 -->
        <div class="questao">
            <div class="q-header certa">
                Você acertou!
            </div>
            <div class="q-body">
                <p class="pergunta">2. Qual é 2 + 2?</p>
                
                <div class="alt">
                    <div><span class="chip">A</span></div>
                    <div style="flex:1">
                        <div>3</div>
                        <div class="just">3 é menor que 4</div>
                    </div>
                </div>
                
                <div class="alt correta">
                    <div><span class="chip">B</span></div>
                    <div style="flex:1">
                        <div>4
                            <span class="chip correta">correta</span>
                            <span class="chip marcada">sua escolha</span>
                        </div>
                        <div class="just">4 é a correta</div>
                    </div>
                </div>
                
                <div class="alt">
                    <div><span class="chip">C</span></div>
                    <div style="flex:1">
                        <div>5</div>
                        <div class="just">5 é maior que 4</div>
                    </div>
                </div>
                
                <div class="alt">
                    <div><span class="chip">D</span></div>
                    <div style="flex:1">
                        <div>22</div>
                        <div class="just">22 não é resultado de soma</div>
                    </div>
                </div>
            </div>
        </div>

        <a href="index.php" class="btn-submit">Novo Quiz</a>
    </div>
</body>
</html>
