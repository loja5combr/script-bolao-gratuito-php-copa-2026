<?php
require_once 'functions.php';
include 'header.php';

$jogos = listarJogosComGanhadores();
$jogo_selecionado = isset($_GET['jogo_id']) ? (int)$_GET['jogo_id'] : null;

// Se nenhum jogo foi selecionado, pré-seleciona o mais recente
if (!$jogo_selecionado && !empty($jogos)) {
    $jogo_selecionado = $jogos[0]['id'];
}

$apostas = $jogo_selecionado ? listarApostasPublicas($jogo_selecionado) : [];
?>

<!-- Hero -->
<section class="gradient-hero text-white py-10 md:py-14">
    <div class="container mx-auto px-4 text-center">
        <div class="inline-flex items-center gap-2 bg-white/15 rounded-full px-4 py-1.5 text-sm font-medium mb-5 backdrop-blur-sm">
            <i class="fas fa-trophy text-accent-400"></i>
            Resultados e Apostas
        </div>
        <h1 class="text-3xl md:text-5xl font-black tracking-tight mb-3">
            Acompanhe os <span class="text-accent-400">Resultados</span>
        </h1>
        <p class="text-white/70 max-w-lg mx-auto mb-6">Veja os placares oficiais, ganhadores e todos os palpites registrados.</p>
        <a href="index.php" class="inline-flex items-center gap-2 bg-white/20 hover:bg-white/30 text-white px-6 py-3 rounded-xl font-bold transition backdrop-blur-sm">
            <i class="fas fa-pen-to-square"></i> Fazer Minha Aposta
        </a>
    </div>
</section>

<div class="container mx-auto px-4 -mt-6 relative z-10 pb-12">
    <div class="max-w-6xl mx-auto">
        <div class="grid lg:grid-cols-3 gap-6">
            <!-- Sidebar: Lista de Jogos -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden sticky top-24">
                    <div class="bg-dark-600 text-white px-5 py-4">
                        <h2 class="font-bold text-sm flex items-center gap-2">
                            <i class="fas fa-list-ol"></i> Selecione o Jogo
                        </h2>
                    </div>
                    <div class="divide-y divide-gray-50 max-h-[600px] overflow-y-auto">
                        <?php foreach($jogos as $j): ?>
                            <a href="apostas.php?jogo_id=<?php echo $j['id']; ?>" 
                               class="block px-5 py-4 transition hover:bg-linktec-50 <?php echo $jogo_selecionado == $j['id'] ? 'bg-linktec-50 border-l-3 border-linktec-500' : ''; ?>">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="text-xs font-semibold text-gray-400"><?php echo date('d/m/Y H:i', strtotime($j['data_hora'])); ?></span>
                                    <?php if($j['resultado_a'] !== null): ?>
                                        <span class="text-[10px] bg-accent-500/10 text-accent-600 px-2 py-0.5 rounded-full font-bold">Finalizado</span>
                                    <?php else: ?>
                                        <span class="text-[10px] bg-linktec-100 text-linktec-600 px-2 py-0.5 rounded-full font-bold">Aberto</span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex items-center justify-center gap-2 text-sm">
                                    <?php if($j['pais_a']): ?><span class="fi fi-<?php echo $j['pais_a']; ?> rounded" style="width:20px;height:14px;"></span><?php endif; ?>
                                    <span class="font-bold text-dark-500 truncate max-w-[70px] text-right"><?php echo sanitize($j['time_a']); ?></span>
                                    <span class="text-xs font-black text-gray-400">
                                        <?php echo $j['resultado_a'] !== null ? $j['resultado_a'] : '?'; ?>
                                        ×
                                        <?php echo $j['resultado_b'] !== null ? $j['resultado_b'] : '?'; ?>
                                    </span>
                                    <span class="font-bold text-dark-500 truncate max-w-[70px] text-left"><?php echo sanitize($j['time_b']); ?></span>
                                    <?php if($j['pais_b']): ?><span class="fi fi-<?php echo $j['pais_b']; ?> rounded" style="width:20px;height:14px;"></span><?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Detalhes -->
            <div class="lg:col-span-2">
                <?php if(!$jogo_selecionado): ?>
                    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-12 text-center">
                        <div class="w-20 h-20 bg-linktec-50 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-arrow-left text-3xl text-linktec-400"></i>
                        </div>
                        <h2 class="text-xl font-bold text-dark-500 mb-2">Selecione um jogo</h2>
                        <p class="text-gray-400">Escolha um jogo na lista ao lado para ver os palpites e ganhadores.</p>
                    </div>
                <?php else: 
                    $info_jogo = array_filter($jogos, function($j) use ($jogo_selecionado) { return $j['id'] == $jogo_selecionado; });
                    $info_jogo = reset($info_jogo);
                ?>
                    <div class="space-y-6">
                        <!-- Card Resultado Oficial -->
                        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                            <div class="bg-dark-600 text-white px-6 py-4 flex items-center gap-2">
                                <i class="fas fa-flag-checkered"></i>
                                <h2 class="font-bold text-sm">Resultado Oficial</h2>
                            </div>
                            <div class="p-6 md:p-8">
                                <div class="flex items-center justify-center gap-4 md:gap-8">
                                    <div class="text-center flex-1">
                                        <?php if($info_jogo['pais_a']): ?>
                                            <span class="fi fi-<?php echo $info_jogo['pais_a']; ?> rounded shadow-md mb-2" style="width:48px;height:32px;display:inline-block;"></span>
                                        <?php else: ?>
                                            <div class="w-12 h-8 bg-linktec-50 rounded flex items-center justify-center mx-auto mb-2">
                                                <i class="fas fa-shield-halved text-xl text-linktec-500"></i>
                                            </div>
                                        <?php endif; ?>
                                        <p class="font-extrabold text-dark-500 text-sm md:text-base mt-1"><?php echo sanitize($info_jogo['time_a']); ?></p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-4xl md:text-5xl font-black text-dark-500 score-input bg-gray-50 px-5 py-3 rounded-2xl">
                                            <?php echo $info_jogo['resultado_a'] !== null ? $info_jogo['resultado_a'] : '-'; ?>
                                        </span>
                                        <span class="text-2xl font-light text-gray-300">×</span>
                                        <span class="text-4xl md:text-5xl font-black text-dark-500 score-input bg-gray-50 px-5 py-3 rounded-2xl">
                                            <?php echo $info_jogo['resultado_b'] !== null ? $info_jogo['resultado_b'] : '-'; ?>
                                        </span>
                                    </div>
                                    <div class="text-center flex-1">
                                        <?php if($info_jogo['pais_b']): ?>
                                            <span class="fi fi-<?php echo $info_jogo['pais_b']; ?> rounded shadow-md mb-2" style="width:48px;height:32px;display:inline-block;"></span>
                                        <?php else: ?>
                                            <div class="w-12 h-8 bg-accent-50 rounded flex items-center justify-center mx-auto mb-2">
                                                <i class="fas fa-shield-halved text-xl text-accent-500"></i>
                                            </div>
                                        <?php endif; ?>
                                        <p class="font-extrabold text-dark-500 text-sm md:text-base mt-1"><?php echo sanitize($info_jogo['time_b']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Ganhadores -->
                        <?php if(!empty($info_jogo['ganhadores'])): ?>
                            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                                <div class="bg-accent-500 text-white px-6 py-4 flex items-center gap-2">
                                    <i class="fas fa-trophy"></i>
                                    <h2 class="font-bold text-sm">Ganhadores deste Jogo</h2>
                                </div>
                                <div class="p-6">
                                    <div class="grid sm:grid-cols-2 gap-4">
                                        <?php foreach($info_jogo['ganhadores'] as $g): ?>
                                            <div class="bg-accent-50 rounded-xl p-4 text-center border border-accent-100">
                                                <div class="w-10 h-10 bg-accent-500 rounded-full flex items-center justify-center mx-auto mb-2">
                                                    <i class="fas fa-medal text-white text-sm"></i>
                                                </div>
                                                <p class="font-bold text-dark-500"><?php echo sanitize(mascararNome($g['nome'])); ?></p>
                                                <p class="text-xs text-gray-500"><?php echo sanitize($g['cidade']); ?></p>
                                                <p class="text-accent-600 font-extrabold text-lg mt-1">R$ <?php echo number_format($info_jogo['premio_rateado'], 2, ',', '.'); ?></p>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php elseif($info_jogo['resultado_a'] !== null): ?>
                            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-6 text-center">
                                <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-face-frown text-2xl text-gray-400"></i>
                                </div>
                                <p class="text-gray-500 italic">Ninguém acertou o placar exato deste jogo.</p>
                            </div>
                        <?php endif; ?>

                        <!-- Tabela de Palpites -->
                        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                            <div class="bg-dark-600 text-white px-6 py-4 flex items-center gap-2">
                                <i class="fas fa-list"></i>
                                <h2 class="font-bold text-sm">Todos os Palpites</h2>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left">
                                    <thead>
                                        <tr class="bg-gray-50 text-xs uppercase tracking-wider text-gray-400 font-bold">
                                            <th class="p-4">Participante</th>
                                            <th class="p-4">Cidade</th>
                                            <th class="p-4 text-center">Palpite</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50">
                                        <?php if (empty($apostas)): ?>
                                            <tr>
                                                <td colspan="3" class="p-8 text-center text-gray-400 italic">Nenhuma aposta registrada para este jogo.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach($apostas as $ap): ?>
                                                <tr class="hover:bg-linktec-50/50 transition <?php echo $ap['desclassificado'] ? 'bg-red-50/30' : ''; ?>">
                                                    <td class="p-4">
                                                        <div class="flex items-center gap-3">
                                                            <div class="w-8 h-8 <?php echo $ap['desclassificado'] ? 'bg-red-100 text-red-500' : 'bg-linktec-100 text-linktec-600'; ?> rounded-full flex items-center justify-center font-bold text-xs">
                                                                <?php echo strtoupper(substr($ap['nome'], 0, 1)); ?>
                                                            </div>
                                                            <div>
                                                                <span class="font-semibold text-dark-500 text-sm"><?php echo sanitize(mascararNome($ap['nome'])); ?></span>
                                                                <?php if($ap['desclassificado']): ?>
                                                                    <span class="text-[10px] bg-red-100 text-red-600 px-1.5 py-0.5 rounded font-bold ml-1.5">DESCLASSIFICADO</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="p-4 text-gray-500 text-sm"><?php echo sanitize($ap['cidade']); ?></td>
                                                    <td class="p-4 text-center">
                                                        <span class="inline-flex items-center gap-1.5 bg-gray-50 rounded-lg px-3 py-1.5 font-bold text-dark-500 <?php echo $ap['desclassificado'] ? 'line-through opacity-50' : ''; ?>">
                                                            <?php echo $ap['palpite_a']; ?>
                                                            <span class="text-gray-300 text-xs">×</span>
                                                            <?php echo $ap['palpite_b']; ?>
                                                        </span>
                                                        <?php if($ap['desclassificado'] && $ap['motivo_desclassificacao']): ?>
                                                            <p class="text-[10px] text-red-500 mt-1 italic"><?php echo sanitize($ap['motivo_desclassificacao']); ?></p>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
