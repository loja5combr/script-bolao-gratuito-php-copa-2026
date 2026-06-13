<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn()) {
    header('Location: admin_login.php');
    exit;
}

// Salvar Configurações de Prêmio
if (isset($_POST['save_config']) && validateCSRFToken($_POST['csrf_token'])) {
    setConfig('valor_premio', $_POST['valor_premio']);
    setConfig('descricao_premio', $_POST['descricao_premio']);
}

// Salvar Regras e Termos
if (isset($_POST['save_regras']) && validateCSRFToken($_POST['csrf_token'])) {
    setConfig('regras_termos', $_POST['regras_termos']);
}

// Trocar Senha
if (isset($_POST['change_password']) && validateCSRFToken($_POST['csrf_token'])) {
    $senha_atual = $_POST['senha_atual'];
    $nova_senha = $_POST['nova_senha'];
    $confirmar = $_POST['confirmar_senha'];
    
    $stmt = $db->prepare("SELECT senha FROM admins WHERE usuario = ?");
    $stmt->execute([ADMIN_USER]);
    $admin = $stmt->fetch();
    
    if (!password_verify($senha_atual, $admin['senha'])) {
        $msg_senha = ['tipo' => 'error', 'texto' => 'Senha atual incorreta.'];
    } elseif (strlen($nova_senha) < 6) {
        $msg_senha = ['tipo' => 'error', 'texto' => 'A nova senha deve ter pelo menos 6 caracteres.'];
    } elseif ($nova_senha !== $confirmar) {
        $msg_senha = ['tipo' => 'error', 'texto' => 'As senhas não conferem.'];
    } else {
        $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE admins SET senha = ? WHERE usuario = ?");
        $stmt->execute([$hash, ADMIN_USER]);
        $msg_senha = ['tipo' => 'success', 'texto' => 'Senha alterada com sucesso!'];
    }
}

// Adicionar Jogo
if (isset($_POST['add_jogo']) && validateCSRFToken($_POST['csrf_token'])) {
    $pais_a = !empty($_POST['pais_a']) ? $_POST['pais_a'] : null;
    $pais_b = !empty($_POST['pais_b']) ? $_POST['pais_b'] : null;
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $stmt = $db->prepare("INSERT INTO jogos (time_a, time_b, data_hora, pais_a, pais_b, ativo) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([sanitize($_POST['time_a']), sanitize($_POST['time_b']), $_POST['data_hora'], $pais_a, $pais_b, $ativo]);
}

// Atualizar Resultado
if (isset($_POST['set_resultado']) && validateCSRFToken($_POST['csrf_token'])) {
    $stmt = $db->prepare("UPDATE jogos SET resultado_a = ?, resultado_b = ? WHERE id = ?");
    $stmt->execute([(int)$_POST['res_a'], (int)$_POST['res_b'], $_POST['jogo_id']]);
}

// Toggle Ativo
if (isset($_GET['toggle_jogo']) && isset($_GET['tk']) && validateCSRFToken($_GET['tk'])) {
    $jogo_id = (int)$_GET['toggle_jogo'];
    $stmt = $db->prepare("UPDATE jogos SET ativo = CASE WHEN ativo = 1 THEN 0 ELSE 1 END WHERE id = ?");
    $stmt->execute([$jogo_id]);
}

// Toggle Pago
if (isset($_GET['toggle_pago']) && isset($_GET['tk']) && validateCSRFToken($_GET['tk'])) {
    $aposta_id = (int)$_GET['toggle_pago'];
    $stmt = $db->prepare("UPDATE apostas SET pago = CASE WHEN pago = 1 THEN 0 ELSE 1 END WHERE id = ?");
    $stmt->execute([$aposta_id]);
}

// Desclassificar Aposta
if (isset($_GET['desclassificar']) && isset($_GET['tk']) && validateCSRFToken($_GET['tk'])) {
    $aposta_id = (int)$_GET['desclassificar'];
    $motivo = isset($_GET['motivo']) ? trim($_GET['motivo']) : '';
    if (!empty($motivo)) {
        $stmt = $db->prepare("UPDATE apostas SET desclassificado = 1, motivo_desclassificacao = ? WHERE id = ?");
        $stmt->execute([$motivo, $aposta_id]);
    }
}

// Reverter Desclassificação
if (isset($_GET['reverter_desclassificado']) && isset($_GET['tk']) && validateCSRFToken($_GET['tk'])) {
    $aposta_id = (int)$_GET['reverter_desclassificado'];
    $stmt = $db->prepare("UPDATE apostas SET desclassificado = 0, motivo_desclassificacao = NULL WHERE id = ?");
    $stmt->execute([$aposta_id]);
}

// Remover Aposta
if (isset($_GET['del_aposta']) && isset($_GET['tk']) && validateCSRFToken($_GET['tk'])) {
    $stmt = $db->prepare("DELETE FROM apostas WHERE id = ?");
    $stmt->execute([(int)$_GET['del_aposta']]);
}

// Remover Jogo
if (isset($_GET['del_jogo']) && isset($_GET['tk']) && validateCSRFToken($_GET['tk'])) {
    $stmt = $db->prepare("DELETE FROM jogos WHERE id = ?");
    $stmt->execute([(int)$_GET['del_jogo']]);
}

$csrf_url = '&tk=' . urlencode(generateCSRFToken());

$jogos = $db->query("SELECT * FROM jogos ORDER BY data_hora DESC")->fetchAll();
$apostas = $db->query("SELECT a.*, p.nome, p.cpf, j.time_a, j.time_b FROM apostas a JOIN participantes p ON a.participante_id = p.id JOIN jogos j ON a.jogo_id = j.id ORDER BY a.data_aposta DESC")->fetchAll();
$msg_senha = $msg_senha ?? null;

include 'header.php';
?>

<!-- Hero Admin -->
<section class="gradient-hero text-white py-8 md:py-10">
    <div class="container mx-auto px-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <div class="inline-flex items-center gap-2 bg-white/15 rounded-full px-3 py-1 text-xs font-medium mb-3 backdrop-blur-sm">
                    <i class="fas fa-lock text-accent-400"></i>
                    Painel Administrativo
                </div>
                <h1 class="text-2xl md:text-3xl font-black tracking-tight">Gerenciar Bolão</h1>
            </div>
            <div class="flex gap-2">
                <a href="exportar.php" class="px-4 py-2 bg-white/20 rounded-xl text-sm font-bold hover:bg-white/30 transition backdrop-blur-sm">
                    <i class="fas fa-download mr-1.5"></i> Exportar CSV
                </a>
                <a href="admin_logout.php" class="px-4 py-2 bg-red-500/80 rounded-xl text-sm font-bold hover:bg-red-500 transition">
                    <i class="fas fa-right-from-bracket mr-1.5"></i> Sair
                </a>
            </div>
        </div>
    </div>
</section>

<div class="container mx-auto px-4 -mt-6 relative z-10 pb-12">
    <div class="grid lg:grid-cols-3 gap-6">

        <!-- Coluna Principal (esquerda) -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Configuração de Prêmio -->
            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                <div class="bg-dark-600 text-white px-6 py-4 flex items-center gap-2">
                    <i class="fas fa-cog"></i>
                    <h2 class="font-bold text-sm">Configuração do Prêmio</h2>
                </div>
                <div class="p-6">
                    <form action="admin.php" method="POST" class="grid md:grid-cols-5 gap-4 items-end">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="save_config" value="1">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">Valor do Prêmio (R$)</label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 font-bold">R$</span>
                                <input type="number" step="0.01" name="valor_premio" value="<?php echo getConfig('valor_premio'); ?>"
                                    class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">Descrição</label>
                            <input type="text" name="descricao_premio" value="<?php echo getConfig('descricao_premio'); ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                        </div>
                        <button type="submit" class="btn-accent text-white py-3 rounded-xl font-bold text-sm">
                            <i class="fas fa-save mr-1.5"></i> SALVAR
                        </button>
                    </form>
                </div>
            </div>

            <!-- Cadastrar Jogo -->
            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                <div class="bg-linktec-500 text-white px-6 py-4 flex items-center gap-2">
                    <i class="fas fa-plus-circle"></i>
                    <h2 class="font-bold text-sm">Cadastrar Novo Jogo</h2>
                </div>
                <div class="p-6">
                    <form action="admin.php" method="POST" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="add_jogo" value="1">
                        <?php $paises = getPaises(); ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Time A -->
                            <div class="bg-linktec-50/50 rounded-xl p-4 border border-linktec-100">
                                <p class="text-xs font-bold text-linktec-600 uppercase tracking-wider mb-3">Time A</p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Nome</label>
                                        <input type="text" name="time_a" required placeholder="Brasil"
                                            class="w-full px-3 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">País</label>
                                        <select name="pais_a" class="w-full px-3 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-white" onchange="var p=document.getElementById('preview-pais-a'); p.className='fi fi-'+this.value; p.style.display=this.value?'inline-block':'none'">
                                            <option value="">-- Selecione --</option>
                                            <?php foreach($paises as $cod => $nome): ?>
                                                <option value="<?php echo $cod; ?>"><?php echo $nome; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="mt-2 flex items-center gap-2">
                                    <span id="preview-pais-a" class="fi rounded" style="width:28px;height:20px;display:none;"></span>
                                    <span class="text-[10px] text-gray-400">Pré-visualização</span>
                                </div>
                            </div>
                            <!-- Time B -->
                            <div class="bg-accent-50/30 rounded-xl p-4 border border-accent-100">
                                <p class="text-xs font-bold text-accent-600 uppercase tracking-wider mb-3">Time B</p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Nome</label>
                                        <input type="text" name="time_b" required placeholder="Argentina"
                                            class="w-full px-3 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">País</label>
                                        <select name="pais_b" class="w-full px-3 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-white" onchange="var p=document.getElementById('preview-pais-b'); p.className='fi fi-'+this.value; p.style.display=this.value?'inline-block':'none'">
                                            <option value="">-- Selecione --</option>
                                            <?php foreach($paises as $cod => $nome): ?>
                                                <option value="<?php echo $cod; ?>"><?php echo $nome; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="mt-2 flex items-center gap-2">
                                    <span id="preview-pais-b" class="fi rounded" style="width:28px;height:20px;display:none;"></span>
                                    <span class="text-[10px] text-gray-400">Pré-visualização</span>
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4 items-end">
                            <div>
                                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">Data e Hora do Jogo</label>
                                <input type="datetime-local" name="data_hora" required
                                    class="w-full px-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                            </div>
                            <button type="submit" class="btn-primary text-white py-3 rounded-xl font-bold text-sm">
                                <i class="fas fa-plus mr-1.5"></i> ADICIONAR JOGO
                            </button>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="ativo" value="1" checked class="sr-only peer">
                                <div class="w-9 h-5 bg-gray-200 peer-focus:ring-2 peer-focus:ring-linktec-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-accent-500"></div>
                            </label>
                            <span class="text-xs text-gray-500">Jogo ativo (visível para apostas)</span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Jogos e Resultados -->
            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                <div class="bg-dark-600 text-white px-6 py-4 flex items-center gap-2">
                    <i class="fas fa-futbol"></i>
                    <h2 class="font-bold text-sm">Jogos e Resultados</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-gray-50 text-xs uppercase tracking-wider text-gray-400 font-bold">
                                <th class="p-4">Data</th>
                                <th class="p-4">Confronto</th>
                                <th class="p-4 text-center">Resultado</th>
                                <th class="p-4 text-center w-16">Ativo</th>
                                <th class="p-4 text-center w-16">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach($jogos as $j): ?>
                            <tr class="hover:bg-linktec-50/30 transition <?php echo !$j['ativo'] ? 'opacity-50' : ''; ?>">
                                <td class="p-4">
                                    <span class="text-sm font-semibold text-dark-500"><?php echo date('d/m', strtotime($j['data_hora'])); ?></span>
                                    <span class="text-xs text-gray-400 block"><?php echo date('H:i', strtotime($j['data_hora'])); ?></span>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        <?php if($j['pais_a']): ?>
                                            <span class="fi fi-<?php echo $j['pais_a']; ?> rounded" style="width:24px;height:16px;"></span>
                                        <?php else: ?>
                                            <div class="w-6 h-4 bg-linktec-100 rounded flex items-center justify-center text-[8px] text-linktec-600 font-bold"><?php echo strtoupper(substr($j['time_a'], 0, 2)); ?></div>
                                        <?php endif; ?>
                                        <span class="font-bold text-dark-500 text-sm"><?php echo sanitize($j['time_a']); ?></span>
                                        <span class="text-gray-300 text-xs">×</span>
                                        <?php if($j['pais_b']): ?>
                                            <span class="fi fi-<?php echo $j['pais_b']; ?> rounded" style="width:24px;height:16px;"></span>
                                        <?php else: ?>
                                            <div class="w-6 h-4 bg-accent-50 rounded flex items-center justify-center text-[8px] text-accent-600 font-bold"><?php echo strtoupper(substr($j['time_b'], 0, 2)); ?></div>
                                        <?php endif; ?>
                                        <span class="font-bold text-dark-500 text-sm"><?php echo sanitize($j['time_b']); ?></span>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <form action="admin.php" method="POST" class="flex items-center justify-center gap-1.5">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="set_resultado" value="1">
                                        <input type="hidden" name="jogo_id" value="<?php echo $j['id']; ?>">
                                        <input type="number" name="res_a" value="<?php echo $j['resultado_a']; ?>"
                                            class="w-12 border border-gray-200 rounded-lg text-center p-1.5 text-sm font-bold input-focus">
                                        <span class="text-gray-300 text-xs font-bold">×</span>
                                        <input type="number" name="res_b" value="<?php echo $j['resultado_b']; ?>"
                                            class="w-12 border border-gray-200 rounded-lg text-center p-1.5 text-sm font-bold input-focus">
                                        <button type="submit" class="text-linktec-500 hover:text-linktec-700 transition ml-1" title="Salvar resultado">
                                            <i class="fas fa-check-circle text-lg"></i>
                                        </button>
                                    </form>
                                </td>
                                <td class="p-4 text-center">
                                    <a href="admin.php?toggle_jogo=<?php echo $j['id']; ?><?php echo $csrf_url; ?>" class="inline-flex" title="<?php echo $j['ativo'] ? 'Desativar' : 'Ativar'; ?>">
                                        <?php if($j['ativo']): ?>
                                            <span class="w-5 h-5 bg-accent-500 rounded-full flex items-center justify-center"><i class="fas fa-check text-[10px] text-white"></i></span>
                                        <?php else: ?>
                                            <span class="w-5 h-5 bg-gray-300 rounded-full flex items-center justify-center"><i class="fas fa-xmark text-[10px] text-white"></i></span>
                                        <?php endif; ?>
                                    </a>
                                </td>
                                <td class="p-4 text-center">
                                    <a href="admin.php?del_jogo=<?php echo $j['id']; ?><?php echo $csrf_url; ?>"
                                        class="text-red-400 hover:text-red-600 transition"
                                        onclick="return confirm('Excluir este jogo e todas as apostas?')">
                                        <i class="fas fa-trash-can"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Trocar Senha -->
            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                <div class="bg-dark-600 text-white px-6 py-4 flex items-center gap-2">
                    <i class="fas fa-key"></i>
                    <h2 class="font-bold text-sm">Trocar Senha do Admin</h2>
                </div>
                <div class="p-6">
                    <?php if($msg_senha): ?>
                        <div class="<?php echo $msg_senha['tipo'] == 'success' ? 'bg-accent-50 border-accent-200 text-accent-700' : 'bg-red-50 border-red-200 text-red-700'; ?> border px-4 py-3 rounded-xl text-sm mb-4 flex items-center gap-2">
                            <i class="fas fa-<?php echo $msg_senha['tipo'] == 'success' ? 'check-circle' : 'circle-exclamation'; ?>"></i>
                            <?php echo $msg_senha['texto']; ?>
                        </div>
                    <?php endif; ?>
                    <form action="admin.php" method="POST" class="grid md:grid-cols-4 gap-4 items-end">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="change_password" value="1">
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">Senha Atual</label>
                            <input type="password" name="senha_atual" required
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">Nova Senha</label>
                            <input type="password" name="nova_senha" required minlength="6"
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">Confirmar</label>
                            <input type="password" name="confirmar_senha" required minlength="6"
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50">
                        </div>
                        <button type="submit" class="btn-primary text-white py-3 rounded-xl font-bold text-sm">
                            <i class="fas fa-save mr-1.5"></i> ALTERAR
                        </button>
                    </form>
                </div>
            </div>

            <!-- Regras e Termos -->
            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                <div class="bg-dark-600 text-white px-6 py-4 flex items-center gap-2">
                    <i class="fas fa-file-contract"></i>
                    <h2 class="font-bold text-sm">Regras e Termos de Aposta</h2>
                </div>
                <div class="p-6">
                    <form action="admin.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="save_regras" value="1">
                        <textarea name="regras_termos" rows="8" placeholder="Digite as regras e termos do bolão aqui...&#10;&#10;Ex: 1. Cada CPF pode apostar uma vez por jogo.&#10;2. O prêmio é rateado entre todos que acertarem o placar exato.&#10;3. ..."
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl input-focus text-sm bg-gray-50 mb-4"><?php echo sanitize(getConfig('regras_termos')); ?></textarea>
                        <button type="submit" class="btn-accent text-white px-6 py-2.5 rounded-xl font-bold text-sm">
                            <i class="fas fa-save mr-1.5"></i> SALVAR REGRAS
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Coluna Lateral: Últimas Apostas -->
        <div>
            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden sticky top-24">
                <div class="bg-dark-600 text-white px-6 py-4 flex items-center justify-between">
                    <h2 class="font-bold text-sm flex items-center gap-2">
                        <i class="fas fa-clock"></i> Últimas Apostas
                    </h2>
                    <span class="text-[11px] bg-white/20 rounded-full px-2 py-0.5 font-bold"><?php echo count($apostas); ?></span>
                </div>
                <div class="max-h-[650px] overflow-y-auto divide-y divide-gray-50">
                    <?php if(empty($apostas)): ?>
                        <div class="p-6 text-center text-gray-400 text-sm italic">Nenhuma aposta registrada.</div>
                    <?php else: ?>
                        <?php foreach($apostas as $ap): ?>
                        <div class="px-5 py-4 hover:bg-linktec-50/30 transition flex justify-between items-start gap-3 <?php echo $ap['desclassificado'] ? 'bg-red-50/50' : ''; ?>">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <div class="w-7 h-7 <?php echo $ap['desclassificado'] ? 'bg-red-100 text-red-500' : 'bg-linktec-100 text-linktec-600'; ?> rounded-full flex items-center justify-center font-bold text-[10px] shrink-0">
                                        <?php echo strtoupper(substr($ap['nome'], 0, 1)); ?>
                                    </div>
                                    <p class="font-semibold text-dark-500 text-xs truncate"><?php echo sanitize($ap['nome']); ?></p>
                                    <?php if($ap['desclassificado']): ?>
                                        <span class="text-[10px] bg-red-100 text-red-700 px-1.5 py-0.5 rounded font-bold">DESCLASS.</span>
                                    <?php elseif($ap['pago']): ?>
                                        <span class="text-[10px] bg-accent-100 text-accent-700 px-1.5 py-0.5 rounded font-bold">PAGO</span>
                                    <?php else: ?>
                                        <span class="text-[10px] bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded font-bold">PENDENTE</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-gray-500 ml-9">
                                    <?php echo sanitize($ap['time_a']); ?> <?php echo $ap['palpite_a']; ?> × <?php echo $ap['palpite_b']; ?> <?php echo sanitize($ap['time_b']); ?>
                                </p>
                                <?php if($ap['desclassificado'] && $ap['motivo_desclassificacao']): ?>
                                    <p class="text-[10px] text-red-500 ml-9 mt-0.5 italic">Motivo: <?php echo sanitize($ap['motivo_desclassificacao']); ?></p>
                                <?php endif; ?>
                                <p class="text-[10px] text-gray-400 ml-9 mt-0.5"><?php echo date('d/m/Y H:i', strtotime($ap['data_aposta'])); ?></p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <?php if($ap['desclassificado']): ?>
                                    <a href="admin.php?reverter_desclassificado=<?php echo $ap['id']; ?><?php echo $csrf_url; ?>"
                                        class="text-amber-500 hover:text-amber-700 transition"
                                        title="Reverter desclassificação">
                                        <i class="fas fa-rotate-left text-sm"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="javascript:void(0)"
                                        onclick="desclassificarAposta(<?php echo $ap['id']; ?>)"
                                        class="text-red-300 hover:text-red-500 transition"
                                        title="Desclassificar aposta">
                                        <i class="fas fa-ban text-sm"></i>
                                    </a>
                                    <a href="admin.php?toggle_pago=<?php echo $ap['id']; ?><?php echo $csrf_url; ?>"
                                        class="<?php echo $ap['pago'] ? 'text-accent-500 hover:text-accent-700' : 'text-gray-300 hover:text-accent-500'; ?> transition"
                                        title="<?php echo $ap['pago'] ? 'Marcar como NÃO pago' : 'Marcar como PAGO'; ?>">
                                        <i class="fas <?php echo $ap['pago'] ? 'fa-check-circle' : 'fa-circle'; ?> text-sm"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="admin.php?del_aposta=<?php echo $ap['id']; ?><?php echo $csrf_url; ?>"
                                    class="text-red-300 hover:text-red-500 transition"
                                    onclick="return confirm('Remover esta aposta?')">
                                    <i class="fas fa-xmark text-sm"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>
