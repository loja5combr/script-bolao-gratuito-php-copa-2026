<?php
require_once 'functions.php';
include 'header.php';

$mensagem = "";
$sucesso = false;
$id_cadastro = null;
$jogos_disponiveis = listarJogosDisponiveis();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($jogos_disponiveis)) {
    $dados = [
        'nome' => sanitize($_POST['nome']),
        'cpf' => preg_replace("/[^0-9]/", "", $_POST['cpf']),
        'telefone' => sanitize($_POST['telefone']),
        'cidade' => sanitize($_POST['cidade']),
        'chave_pix' => sanitize($_POST['chave_pix']),
        'jogo_id' => (int)$_POST['jogo_id'],
        'palpite_a' => (int)$_POST['palpite_a'],
        'palpite_b' => (int)$_POST['palpite_b']
    ];
    
    $termos = isset($_POST['termos']);

    if (!validateCSRFToken($_POST['csrf_token'])) {
        $mensagem = "Token de segurança inválido. Recarregue a página e tente novamente.";
    } elseif (!$termos) {
        $mensagem = "Você precisa aceitar os termos e condições.";
    } elseif (!validarCPF($dados['cpf'])) {
        $mensagem = "CPF inválido.";
    } else {
        $resultado = cadastrarEApostar($dados);
        if (is_numeric($resultado)) {
            $sucesso = true;
            $id_cadastro = $resultado;
            $_SESSION['participante_id'] = $resultado;
            $_SESSION['participante_nome'] = $dados['nome'];
            // Buscar nomes dos times para compartilhamento
            $stmt = $db->prepare("SELECT time_a, time_b FROM jogos WHERE id = ?");
            $stmt->execute([$dados['jogo_id']]);
            $jogo_palpite = $stmt->fetch();
            $time_palpite_a = $jogo_palpite['time_a'] ?? 'Time A';
            $time_palpite_b = $jogo_palpite['time_b'] ?? 'Time B';
        } else {
            $mensagem = $resultado;
        }
    }
}
?>

<!-- Hero -->
<section class="gradient-hero text-white py-12 md:py-16">
    <div class="container mx-auto px-4 text-center">
        <div
            class="inline-flex items-center gap-2 bg-white/15 rounded-full px-4 py-1.5 text-sm font-medium mb-6 backdrop-blur-sm">
            <span class="w-2 h-2 bg-accent-400 rounded-full pulse-dot"></span>
            Copa do Mundo 2026
        </div>
        <h1 class="text-4xl md:text-5xl lg:text-6xl font-black tracking-tight mb-3">
            Bolão da <span class="text-accent-400">Linktec</span>
        </h1>
        <p class="text-lg md:text-xl text-white/80 max-w-xl mx-auto mb-8">
            Dê seu palpite nos jogos da Copa e concorra a prêmios incríveis!
        </p>
        <div class="inline-flex items-center gap-4 bg-white/10 rounded-2xl px-6 py-4 backdrop-blur-sm">
            <div class="text-left">
                <p class="text-xs text-white/60 uppercase tracking-wider font-semibold">Prêmio</p>
                <p class="text-3xl font-black">R$ <?php echo number_format(getConfig('valor_premio'), 2, ',', '.'); ?>
                </p>
            </div>
            <div class="w-px h-10 bg-white/20"></div>
            <div class="text-left">
                <p class="text-xs text-white/60 uppercase tracking-wider font-semibold">Participação</p>
                <p class="text-lg font-bold text-accent-400">100% Gratuita</p>
            </div>
        </div>
    </div>
</section>

<div class="container mx-auto px-4 -mt-6 relative z-10">
    <div class="max-w-4xl mx-auto">

        <?php if ($sucesso): ?>
        <!-- Sucesso -->
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-8 md:p-10 text-center animate-in">
            <div class="w-20 h-20 bg-accent-500/10 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-check-circle text-4xl text-accent-500"></i>
            </div>
            <h2 class="text-2xl md:text-3xl font-extrabold text-dark-500 mb-2">Aposta Realizada!</h2>
            <p class="text-gray-500 mb-6">Seu ID de participante é:</p>
            <div class="inline-block bg-gray-50 rounded-xl px-6 py-3 mb-8">
                <span class="text-3xl font-black text-linktec-500 tracking-wider">#<?php echo $id_cadastro; ?></span>
            </div>
            <div class="flex flex-col sm:flex-row justify-center gap-3">
                <a href="apostas.php" class="btn-primary text-white px-6 py-3 rounded-xl font-bold">
                    <i class="fas fa-list mr-2"></i> Ver Apostas
                </a>
                <button onclick="compartilhar()" class="btn-accent text-white px-6 py-3 rounded-xl font-bold">
                    <i class="fab fa-whatsapp mr-2"></i> Compartilhar
                </button>
            </div>
        </div>
        <script>
            function compartilhar() {
                const texto = "Meu palpite é <?php echo sanitize($time_palpite_a); ?> <?php echo $dados['palpite_a']; ?> x <?php echo $dados['palpite_b']; ?> <?php echo sanitize($time_palpite_b); ?> no Bolão da Linktec! Copa 2026! Faça o seu também: " + window.location.href;
                window.open("https://api.whatsapp.com/send?text=" + encodeURIComponent(texto));
            }
        </script>

        <?php elseif (empty($jogos_disponiveis)): ?>
        <!-- Sem jogos -->
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-10 text-center animate-in">
            <div class="w-20 h-20 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-calendar-times text-4xl text-amber-500"></i>
            </div>
            <h2 class="text-2xl font-extrabold text-dark-500 mb-2">Nenhum jogo disponível</h2>
            <p class="text-gray-500 mb-6">No momento não há jogos abertos para apostas. Volte em breve!</p>
            <a href="apostas.php" class="btn-primary text-white px-6 py-3 rounded-xl font-bold inline-block">
                <i class="fas fa-trophy mr-2"></i> Ver Resultados
            </a>
        </div>

        <?php else: ?>
        <!-- Formulário -->
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden animate-in">
            <!-- Cabeçalho do card -->
            <div class="bg-gradient-to-r from-linktec-700 to-linktec-500 px-8 py-5">
                <h2 class="text-xl font-bold text-white flex items-center gap-2">
                    <i class="fas fa-pen-to-square"></i> Cadastre-se e Dê seu Palpite
                </h2>
                <p class="text-white/70 text-sm mt-1">Preencha os dados abaixo para participar do bolão.</p>
            </div>

            <?php if ($mensagem): ?>
            <div class="mx-8 mt-6">
                <div
                    class="bg-red-50 border border-red-200 text-red-700 px-5 py-3 rounded-xl text-sm flex items-center gap-2">
                    <i class="fas fa-circle-exclamation"></i> <?php echo $mensagem; ?>
                </div>
            </div>
            <?php endif; ?>

            <form action="index.php" method="POST" class="p-8" onsubmit="return confirmarAposta()">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="grid lg:grid-cols-5 gap-8">
                    <!-- Coluna Dados Pessoais -->
                    <div class="lg:col-span-2 space-y-5">
                        <div class="flex items-center gap-2 mb-1">
                            <span
                                class="w-7 h-7 bg-linktec-100 text-linktec-600 rounded-lg flex items-center justify-center text-xs font-bold">1</span>
                            <h3 class="font-bold text-dark-500 uppercase tracking-wider text-xs">Seus Dados</h3>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-dark-500 mb-1.5">Nome Completo</label>
                            <div class="relative">
                                <i
                                    class="fas fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <input type="text" name="nome" required placeholder="Seu nome completo"
                                    class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                            </div>
                            <p class="text-[11px] text-gray-400 mt-1 ml-1 flex items-center gap-1"><i
                                    class="fas fa-info-circle text-[10px]"></i> O nome deverá ser o mesmo do CPF.</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-dark-500 mb-1.5">CPF</label>
                            <input type="text" name="cpf" placeholder="000.000.000-00" required
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                            <p class="text-[11px] text-gray-400 mt-1 ml-1 flex items-center gap-1"><i
                                    class="fas fa-info-circle text-[10px]"></i> O CPF deverá ser o mesmo do nome.</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-dark-500 mb-1.5">WhatsApp</label>
                            <input type="text" name="telefone" placeholder="(00)000000000" required
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                            <p class="text-[11px] text-gray-400 mt-1 ml-1 flex items-center gap-1"><i
                                    class="fas fa-info-circle text-[10px]"></i> Número de WhatsApp válido.</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-dark-500 mb-1.5">Cidade</label>
                            <div class="relative">
                                <i
                                    class="fas fa-location-dot absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <input type="text" name="cidade" required placeholder="Sua cidade"
                                    class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                            </div>
                            <p class="text-[11px] text-gray-400 mt-1 ml-1 flex items-center gap-1"><i
                                    class="fas fa-info-circle text-[10px]"></i> Nome da cidade.</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-dark-500 mb-1.5">Chave PIX</label>
                            <div class="relative">
                                <i
                                    class="fa fa-qrcode absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <input type="text" name="chave_pix" required
                                    placeholder="Sua chave PIX (Telefone, CPF ou e-mail)"
                                    class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                            </div>
                            <p class="text-[11px] text-gray-400 mt-1 ml-1 flex items-center gap-1"><i
                                    class="fas fa-info-circle text-[10px]"></i> O titular deverá ser o mesmo do nome e
                                CPF e válido.</p>
                        </div>
                    </div>

                    <!-- Coluna Aposta -->
                    <div class="lg:col-span-3 space-y-5">
                        <div class="flex items-center gap-2 mb-1">
                            <span
                                class="w-7 h-7 bg-accent-500/20 text-accent-600 rounded-lg flex items-center justify-center text-xs font-bold">2</span>
                            <h3 class="font-bold text-dark-500 uppercase tracking-wider text-xs">Sua Aposta</h3>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-dark-500 mb-1.5">Selecione o Jogo</label>
                            <div class="relative">
                                <i
                                    class="fas fa-futbol absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <select name="jogo_id" id="select-jogo" required
                                    class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50 appearance-none"
                                    onchange="atualizarPlacar()">
                                    <?php foreach($jogos_disponiveis as $j): ?>
                                    <option value="<?php echo $j['id']; ?>"
                                        data-time-a="<?php echo sanitize($j['time_a']); ?>"
                                        data-time-b="<?php echo sanitize($j['time_b']); ?>"
                                        data-pais-a="<?php echo $j['pais_a'] ?? ''; ?>"
                                        data-pais-b="<?php echo $j['pais_b'] ?? ''; ?>">
                                        <?php echo sanitize($j['time_a']); ?> × <?php echo sanitize($j['time_b']); ?> —
                                        <?php echo date('d/m H:i', strtotime($j['data_hora'])); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <!-- Preview bandeiras -->
                            <div class="flex items-center justify-center gap-3 mt-2">
                                <span id="bandeira-a" class="fi rounded shadow-sm"
                                    style="width:40px;height:28px;display:none;"></span>
                                <span class="text-xs text-gray-400">×</span>
                                <span id="bandeira-b" class="fi rounded shadow-sm"
                                    style="width:40px;height:28px;display:none;"></span>
                            </div>
                        </div>

                        <!-- Placar -->
                        <div
                            class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-2xl p-6 border-2 border-dashed border-gray-200">
                            <p class="text-center text-xs font-bold text-gray-400 uppercase tracking-widest mb-5">Placar
                                do Jogo</p>
                            <div class="flex items-center justify-center gap-3 md:gap-6">
                                <!-- Time A -->
                                <div class="text-center flex-1 max-w-[120px]">
                                    <div id="escudo-a"
                                        class="w-14 h-14 bg-white rounded-2xl shadow-sm flex items-center justify-center mx-auto mb-3 border border-gray-100">
                                        <i class="fas fa-shield-halved text-xl text-linktec-500"></i>
                                    </div>
                                    <p id="nome-time-a"
                                        class="text-[11px] font-bold text-dark-500 uppercase tracking-wider mb-2 truncate">
                                        Time A</p>
                                    <input type="number" name="palpite_a" min="0" value="0" required
                                        class="score-input w-full p-3 border-2 border-gray-200 rounded-xl text-center text-3xl font-black input-focus bg-white">
                                </div>

                                <!-- X central -->
                                <div class="flex flex-col items-center gap-1 pt-4">
                                    <span class="text-3xl font-black text-gray-300">×</span>
                                </div>

                                <!-- Time B -->
                                <div class="text-center flex-1 max-w-[120px]">
                                    <div id="escudo-b"
                                        class="w-14 h-14 bg-white rounded-2xl shadow-sm flex items-center justify-center mx-auto mb-3 border border-gray-100">
                                        <i class="fas fa-shield-halved text-xl text-accent-500"></i>
                                    </div>
                                    <p id="nome-time-b"
                                        class="text-[11px] font-bold text-dark-500 uppercase tracking-wider mb-2 truncate">
                                        Time B</p>
                                    <input type="number" name="palpite_b" min="0" value="0" required
                                        class="score-input w-full p-3 border-2 border-gray-200 rounded-xl text-center text-3xl font-black input-focus bg-white">
                                </div>
                            </div>
                        </div>

                        <!-- Termos e Botão -->
                        <div class="flex items-start gap-3 pt-2">
                            <input type="checkbox" name="termos" id="termos" required
                                class="mt-1 w-4 h-4 rounded border-gray-300 text-linktec-500 focus:ring-linktec-500">
                            <label for="termos" class="text-xs text-gray-500 leading-relaxed">
                                Aceito as <button type="button"
                                    onclick="document.getElementById('modal-regras').classList.remove('hidden')"
                                    class="text-linktec-500 underline hover:text-linktec-700">regras e termos</button>
                                do bolão. Seus dados serão usados exclusivamente para este bolão e validados no momento do prêmio, papalpites inválidos ou participantes que não cumprirem as regras serão desclassificados.
                            </label>
                        </div>

                        <button type="submit"
                            class="w-full btn-primary text-white py-4 rounded-xl text-lg font-extrabold tracking-wide shadow-lg shadow-linktec-500/25">
                            <i class="fas fa-paper-plane mr-2"></i> ENVIAR MINHA APOSTA GRATUITAMENTE
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Regras -->
<?php $regras = getConfig('regras_termos'); ?>
<?php if (!empty(trim($regras))): ?>
<div id="modal-regras"
    class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[80vh] overflow-y-auto animate-in">
        <div class="bg-dark-600 text-white px-6 py-4 rounded-t-2xl flex items-center justify-between sticky top-0 z-10">
            <h3 class="font-bold flex items-center gap-2"><i class="fas fa-file-contract"></i> Regras e Termos</h3>
            <button onclick="document.getElementById('modal-regras').classList.add('hidden')"
                class="text-white/70 hover:text-white text-xl leading-none">&times;</button>
        </div>
        <div class="p-6 text-sm text-dark-500 leading-relaxed whitespace-pre-wrap">
            <?php echo nl2br(sanitize($regras)); ?></div>
        <div class="px-6 pb-6">
            <button
                onclick="document.getElementById('modal-regras').classList.add('hidden'); document.getElementById('termos').checked = true;"
                class="btn-primary text-white px-6 py-2.5 rounded-xl font-bold text-sm w-full">Li e Aceito as
                Regras</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>