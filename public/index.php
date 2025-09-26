<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../src/Config.php';

$erro = "";
$sucesso = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $codigo = trim($_POST['codigo'] ?? '');

    // Validações
    if (empty($nome)) {
        $erro = "Por favor, insira seu nome.";
    } elseif (strlen($nome) < 2) {
        $erro = "Nome deve ter pelo menos 2 caracteres.";
    } elseif ($codigo !== Config::CODIGO_REUNIAO) {
        $erro = "Código de acesso inválido.";
    } elseif (!Config::verificarSalaWherebyAtiva()) {
        $erro = "A sala de reunião não está disponível no momento.";
    } else {
        // Login bem-sucedido
        $_SESSION['liberado'] = true;
        $_SESSION['nome'] = htmlspecialchars($nome, ENT_QUOTES, 'UTF-8');
        $_SESSION['login_time'] = time();
        
        header("Location: meeting.php");
        exit;
    }
}

// Limpar sessão expirada
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > Config::SESSAO_DURACAO) {
    session_destroy();
    session_start();
    $erro = "Sua sessão expirou. Faça login novamente.";
}

// Verificar se saiu com sucesso
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $sucesso = "Logout realizado com sucesso!";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acessar Reunião - FabricadaNet</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- CSS Inline para garantir carregamento -->
    <style>
    /* Animações personalizadas */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes shake {

        0%,
        100% {
            transform: translateX(0);
        }

        25% {
            transform: translateX(-5px);
        }

        75% {
            transform: translateX(5px);
        }
    }

    .animate-fade-in {
        animation: fadeIn 0.5s ease-in-out;
    }

    .animate-shake {
        animation: shake 0.5s ease-in-out;
    }

    /* Gradiente personalizado */
    .bg-gradient-custom {
        background: linear-gradient(135deg, #e0f2fe 0%, #e8eaf6 100%);
    }

    /* Hover effects */
    .btn-hover:hover {
        transform: scale(1.02);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }

    /* Input focus */
    .input-focus:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        outline: none;
    }

    /* Card shadow */
    .card-shadow {
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
    }
    </style>
</head>

<body class="bg-gradient-custom min-h-screen flex items-center justify-center p-4">
    <div class="bg-white card-shadow rounded-3xl p-8 max-w-md w-full animate-fade-in">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-blue-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z">
                    </path>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Entrar na Reunião</h1>
            <p class="text-gray-600">Digite suas credenciais para acessar</p>
        </div>

        <?php if ($erro): ?>
        <div class="bg-red-50 border-l-4 border-red-400 text-red-700 px-4 py-3 rounded-r mb-6 animate-shake">
            <div class="flex">
                <svg class="w-5 h-5 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                        clip-rule="evenodd"></path>
                </svg>
                <?= htmlspecialchars($erro) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
        <div class="bg-green-50 border-l-4 border-green-400 text-green-700 px-4 py-3 rounded-r mb-6">
            <div class="flex">
                <svg class="w-5 h-5 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                        clip-rule="evenodd"></path>
                </svg>
                <?= htmlspecialchars($sucesso) ?>
            </div>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6" novalidate>
            <div>
                <label for="nome" class="block text-sm font-medium text-gray-700 mb-2">
                    Nome completo
                </label>
                <input type="text" id="nome" name="nome"
                    value="<?= htmlspecialchars($_POST['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full border-2 border-gray-200 rounded-xl px-4 py-3 input-focus transition-all duration-200"
                    placeholder="Seu nome completo" required minlength="2" maxlength="50">
            </div>

            <div>
                <label for="codigo" class="block text-sm font-medium text-gray-700 mb-2">
                    Código de acesso
                </label>
                <input type="password" id="codigo" name="codigo"
                    class="w-full border-2 border-gray-200 rounded-xl px-4 py-3 input-focus transition-all duration-200"
                    placeholder="Digite o código" required>
            </div>

            <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-4 rounded-xl transition-all duration-200 btn-hover focus:ring-4 focus:ring-blue-200">
                <span class="flex items-center justify-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1">
                        </path>
                    </svg>
                    Entrar na Reunião
                </span>
            </button>
        </form>

        <div class="mt-8 pt-6 border-t border-gray-200">
            <p class="text-sm text-gray-500 text-center">
                Desenvolvido com ❤️ pela
                <a href="https://fabricadanet.com"
                    class="font-semibold text-blue-600 hover:text-blue-800 transition-colors" target="_blank"
                    rel="noopener">
                    FabricadaNet
                </a>
            </p>

            <?php if (Config::CODIGO_REUNIAO === "12345"): ?>
            <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                <p class="text-xs text-yellow-700 text-center">
                    🔓 <strong>Demo:</strong> Use o código <code class="bg-yellow-100 px-1 rounded">12345</code> para
                    testar
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Adicionar feedback visual nos inputs
    document.querySelectorAll('input[required]').forEach(input => {
        input.addEventListener('invalid', function(e) {
            this.classList.add('border-red-400', 'animate-shake');
        });

        input.addEventListener('input', function(e) {
            this.classList.remove('border-red-400', 'animate-shake');
        });
    });

    // Auto-focus no primeiro campo
    document.getElementById('nome').focus();
    </script>
</body>

</html>