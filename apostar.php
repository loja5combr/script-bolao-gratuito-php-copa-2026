<?php
require_once 'functions.php';
include 'header.php';

if (!isset($_SESSION['participante_id'])) {
    header('Location: index.php');
    exit;
}

$participante_id = $_SESSION['participante_id'];
$nome_participante = $_SESSION['participante_nome'];
$mensagem = "";
$tipo_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['jogo_id'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $mensagem = "Token de segurança inválido. Recarregue a página.";
        $tipo_msg = "error";
    } else {
        $jogo_id = $_POST['jogo_id'];
        $palpite_a = (int)$_POST['palpite_a'];
        $palpite_b = (int)$_POST['palpite_b'];
        
        $resultado = salvarAposta($participante_id, $jogo_id, $palpite_a, $palpite_b);
        
        if ($resultado === true) {
            $mensagem = "Aposta realizada com sucesso!";
            $tipo_msg = "success";
        } else {
            $mensagem = $resultado;
            $tipo_msg = "error";
        }
    }
}

$jogos = listarJogosDisponiveis();
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-3xl mx-auto">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold">Olá, <?php echo explode(' ', $nome_participante)[0]; ?>!</h1>
            <a href="logout_user.php" class="text-red-500 hover:underline">Sair</a>
        </div>

        <h2 class="text-xl font-semibold mb-6">Jogos Disponíveis para Apostar</h2>

        <?php if ($mensagem): ?>
            <div class="<?php echo $tipo_msg == 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?> p-4 rounded mb-6">
                <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <div class="space-y-4">
            <?php if (empty($jogos)): ?>
                <div class="bg-white p-8 text-center rounded-lg shadow">
                    <p class="text-gray-500">Não há jogos disponíveis para aposta no momento.</p>
                </div>
            <?php else: ?>
                <?php foreach($jogos as $jogo): ?>
                    <div class="bg-white p-6 rounded-xl shadow-md card-jogo">
                        <form action="apostar.php" method="POST" class="flex flex-col md:flex-row items-center justify-between gap-4">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="jogo_id" value="<?php echo $jogo['id']; ?>">
                            
                            <div class="text-center md:text-left flex-1">
                                <p class="text-xs text-gray-500 font-bold uppercase"><?php echo date('d/m/Y H:i', strtotime($jogo['data_hora'])); ?></p>
                                <div class="flex items-center justify-center md:justify-start mt-2">
                                    <span class="text-lg font-bold w-24 text-right"><?php echo $jogo['time_a']; ?></span>
                                    <div class="mx-4 flex items-center gap-2">
                                        <input type="number" name="palpite_a" min="0" required class="w-12 p-2 border rounded text-center font-bold text-xl">
                                        <span class="font-bold">x</span>
                                        <input type="number" name="palpite_b" min="0" required class="w-12 p-2 border rounded text-center font-bold text-xl">
                                    </div>
                                    <span class="text-lg font-bold w-24 text-left"><?php echo $jogo['time_b']; ?></span>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn-brasil px-8 py-2 rounded-full shadow hover:opacity-90 transition">
                                APOSTAR
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
