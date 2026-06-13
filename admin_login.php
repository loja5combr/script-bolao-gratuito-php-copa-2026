<?php
require_once 'config.php';

$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'];
    $senha = $_POST['senha'];

    if (!validateCSRFToken($_POST['csrf_token'])) {
        $erro = "Token de segurança inválido. Recarregue a página.";
    } else {
        $stmt = $db->prepare("SELECT * FROM admins WHERE usuario = ?");
        $stmt->execute([$usuario]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($senha, $admin['senha'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            header('Location: admin.php');
            exit;
        } else {
            $erro = "Usuário ou senha incorretos.";
        }
    }
}

include 'header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center px-4">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-linktec-500 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg shadow-linktec-500/30">
                <i class="fas fa-lock text-2xl text-white"></i>
            </div>
            <h2 class="text-2xl font-extrabold text-dark-500">Painel Admin</h2>
            <p class="text-sm text-gray-400 mt-1">Área restrita da Linktec Internet</p>
        </div>

        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <div class="bg-dark-600 text-white px-6 py-4">
                <h3 class="font-bold text-sm flex items-center gap-2">
                    <i class="fas fa-sign-in-alt"></i> Acessar Sistema
                </h3>
            </div>
            <div class="p-6">
                <?php if($erro): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm mb-5 flex items-center gap-2">
                        <i class="fas fa-circle-exclamation"></i> <?php echo $erro; ?>
                    </div>
                <?php endif; ?>
                <form action="admin_login.php" method="POST" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <div>
                        <label class="block text-sm font-semibold text-dark-500 mb-1.5">Usuário</label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="text" name="usuario" required placeholder="admin"
                                class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-dark-500 mb-1.5">Senha</label>
                        <div class="relative">
                            <i class="fas fa-key absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="password" name="senha" required placeholder="••••••••"
                                class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                        </div>
                    </div>
                    <button type="submit" class="w-full btn-primary text-white py-3 rounded-xl font-bold shadow-lg shadow-linktec-500/25">
                        <i class="fas fa-arrow-right-to-bracket mr-2"></i> Entrar
                    </button>
                </form>
            </div>
        </div>

        <p class="text-center mt-6 text-xs text-gray-400">
            <i class="fas fa-shield-halved mr-1"></i> Área restrita — acesso exclusivo para administradores.
        </p>
    </div>
</div>

<?php include 'footer.php'; ?>
