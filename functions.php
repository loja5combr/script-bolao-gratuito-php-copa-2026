<?php
require_once 'config.php';

function getConfig($chave) {
    global $db;
    $stmt = $db->prepare("SELECT valor FROM configuracoes WHERE chave = ?");
    $stmt->execute([$chave]);
    $res = $stmt->fetch();
    return $res ? $res['valor'] : '';
}

function setConfig($chave, $valor) {
    global $db;
    $stmt = $db->prepare("INSERT OR REPLACE INTO configuracoes (chave, valor) VALUES (?, ?)");
    return $stmt->execute([$chave, $valor]);
}

function cadastrarEApostar($dados) {
    global $db;
    try {
        $db->beginTransaction();

        // 1. Verificar se o participante já existe pelo CPF
        $stmt = $db->prepare("SELECT id, chave_pix FROM participantes WHERE cpf = ?");
        $stmt->execute([$dados['cpf']]);
        $participante = $stmt->fetch();

        if ($participante) {
            $participante_id = $participante['id'];
            // Atualizar dados do participante existente (mantém chave PIX mais recente)
            $stmt = $db->prepare("UPDATE participantes SET nome = ?, telefone = ?, cidade = ?, chave_pix = ? WHERE id = ?");
            $stmt->execute([$dados['nome'], $dados['telefone'], $dados['cidade'], $dados['chave_pix'], $participante_id]);
        } else {
            // Criar novo participante
            $stmt = $db->prepare("INSERT INTO participantes (nome, cpf, telefone, cidade, chave_pix) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$dados['nome'], $dados['cpf'], $dados['telefone'], $dados['cidade'], $dados['chave_pix']]);
            $participante_id = $db->lastInsertId();
        }

        // 2. Verificar se o jogo ainda permite apostas
        $stmt = $db->prepare("SELECT data_hora FROM jogos WHERE id = ?");
        $stmt->execute([$dados['jogo_id']]);
        $jogo = $stmt->fetch();
        
        if (!$jogo) throw new Exception("Jogo não encontrado.");
        
        $segundos_restantes = strtotime($jogo['data_hora']) - time();
        if ($segundos_restantes < (MINUTOS_ENCERRAMENTO * 60)) {
            throw new Exception("Apostas encerradas! As apostas fecham " . MINUTOS_ENCERRAMENTO . " minutos antes do jogo.");
        }

        // 3. Verificar se o CPF já apostou neste jogo
        $stmt = $db->prepare("SELECT id FROM apostas WHERE participante_id = ? AND jogo_id = ?");
        $stmt->execute([$participante_id, $dados['jogo_id']]);
        if ($stmt->fetch()) {
            throw new Exception("Você já realizou uma aposta neste jogo. Cada CPF pode apostar apenas uma vez por jogo.");
        }

        // 4. Verificar se a chave PIX já foi usada por OUTRO participante neste mesmo jogo
        $stmt = $db->prepare("
            SELECT a.id FROM apostas a 
            JOIN participantes p ON a.participante_id = p.id 
            WHERE a.jogo_id = ? AND p.chave_pix = ? AND p.id != ?
        ");
        $stmt->execute([$dados['jogo_id'], $dados['chave_pix'], $participante_id]);
        if ($stmt->fetch()) {
            throw new Exception("Esta chave PIX já foi utilizada por outro participante neste jogo. Cada chave PIX só pode ser usada uma vez por jogo.");
        }

        // 5. Salvar a aposta
        $stmt = $db->prepare("INSERT INTO apostas (participante_id, jogo_id, palpite_a, palpite_b) VALUES (?, ?, ?, ?)");
        $stmt->execute([$participante_id, $dados['jogo_id'], $dados['palpite_a'], $dados['palpite_b']]);

        $db->commit();
        return $participante_id;
    } catch (Exception $e) {
        $db->rollBack();
        return $e->getMessage();
    }
}

function listarJogosComGanhadores() {
    global $db;
    $jogos = $db->query("SELECT * FROM jogos WHERE ativo = 1 ORDER BY data_hora DESC")->fetchAll();
    $valor_total = (float)getConfig('valor_premio');
    
    foreach ($jogos as &$j) {
        if ($j['resultado_a'] !== null) {
            $stmt = $db->prepare("
                SELECT p.nome, p.cidade 
                FROM apostas a 
                JOIN participantes p ON a.participante_id = p.id 
                WHERE a.jogo_id = ? AND a.palpite_a = ? AND a.palpite_b = ? AND a.desclassificado = 0
            ");
            $stmt->execute([$j['id'], $j['resultado_a'], $j['resultado_b']]);
            $j['ganhadores'] = $stmt->fetchAll();
            $count = count($j['ganhadores']);
            $j['premio_rateado'] = $count > 0 ? $valor_total / $count : 0;
        } else {
            $j['ganhadores'] = [];
            $j['premio_rateado'] = 0;
        }
    }
    return $jogos;
}

function listarJogosDisponiveis() {
    global $db;
    $agora = date('Y-m-d H:i:s', strtotime('+' . MINUTOS_ENCERRAMENTO . ' minutes'));
    $stmt = $db->prepare("SELECT * FROM jogos WHERE ativo = 1 AND data_hora > ? ORDER BY data_hora ASC");
    $stmt->execute([$agora]);
    return $stmt->fetchAll();
}

function salvarAposta($participante_id, $jogo_id, $palpite_a, $palpite_b) {
    global $db;
    try {
        $db->beginTransaction();

        // Verificar se o jogo ainda permite apostas (10 min antes)
        $stmt = $db->prepare("SELECT data_hora FROM jogos WHERE id = ?");
        $stmt->execute([$jogo_id]);
        $jogo = $stmt->fetch();

        if (!$jogo) throw new Exception("Jogo não encontrado.");

        $segundos_restantes = strtotime($jogo['data_hora']) - time();
        if ($segundos_restantes < (MINUTOS_ENCERRAMENTO * 60)) {
            throw new Exception("Apostas encerradas! As apostas fecham " . MINUTOS_ENCERRAMENTO . " minutos antes do jogo.");
        }

        // Verificar se o participante já apostou neste jogo
        $stmt = $db->prepare("SELECT id FROM apostas WHERE participante_id = ? AND jogo_id = ?");
        $stmt->execute([$participante_id, $jogo_id]);
        if ($stmt->fetch()) {
            throw new Exception("Você já realizou uma aposta neste jogo. Cada CPF pode apostar apenas uma vez por jogo.");
        }

        // Verificar se a chave PIX do participante já foi usada por outro neste jogo
        $stmt = $db->prepare("
            SELECT a.id FROM apostas a 
            JOIN participantes p ON a.participante_id = p.id 
            WHERE a.jogo_id = ? AND p.chave_pix = (SELECT chave_pix FROM participantes WHERE id = ?) AND p.id != ?
        ");
        $stmt->execute([$jogo_id, $participante_id, $participante_id]);
        if ($stmt->fetch()) {
            throw new Exception("Esta chave PIX já foi utilizada por outro participante neste jogo. Cada chave PIX só pode ser usada uma vez por jogo.");
        }

        // Salvar aposta
        $stmt = $db->prepare("INSERT INTO apostas (participante_id, jogo_id, palpite_a, palpite_b) VALUES (?, ?, ?, ?)");
        $stmt->execute([$participante_id, $jogo_id, $palpite_a, $palpite_b]);

        $db->commit();
        return true;
    } catch (Exception $e) {
        $db->rollBack();
        return $e->getMessage();
    }
}

function listarApostasPublicas($jogo_id = null) {
    global $db;
    $sql = "SELECT p.nome, p.cidade, a.palpite_a, a.palpite_b, j.time_a, j.time_b, j.pais_a, j.pais_b, a.id as aposta_id, a.desclassificado, a.motivo_desclassificacao
            FROM apostas a 
            JOIN participantes p ON a.participante_id = p.id 
            JOIN jogos j ON a.jogo_id = j.id";
    
    if ($jogo_id) {
        $stmt = $db->prepare($sql . " WHERE a.jogo_id = ? ORDER BY a.data_aposta DESC");
        $stmt->execute([$jogo_id]);
        return $stmt->fetchAll();
    }
    
    return $db->query($sql . " ORDER BY a.data_aposta DESC LIMIT 50")->fetchAll();
}

function getPaises() {
    return [
        'af' => 'Afeganistão', 'za' => 'África do Sul', 'al' => 'Albânia',
        'de' => 'Alemanha', 'ad' => 'Andorra', 'ao' => 'Angola',
        'sa' => 'Arábia Saudita', 'dz' => 'Argélia', 'ar' => 'Argentina',
        'am' => 'Armênia', 'au' => 'Austrália', 'at' => 'Áustria',
        'az' => 'Azerbaijão', 'be' => 'Bélgica', 'bo' => 'Bolívia',
        'ba' => 'Bósnia', 'br' => 'Brasil', 'bg' => 'Bulgária',
        'cm' => 'Camarões', 'ca' => 'Canadá', 'cl' => 'Chile',
        'cn' => 'China', 'co' => 'Colômbia', 'kr' => 'Coreia do Sul',
        'ci' => 'Costa do Marfim', 'cr' => 'Costa Rica', 'hr' => 'Croácia',
        'dk' => 'Dinamarca', 'eg' => 'Egito', 'ec' => 'Equador',
        'sk' => 'Eslováquia', 'si' => 'Eslovênia', 'es' => 'Espanha',
        'us' => 'EUA', 'fr' => 'França', 'ga' => 'Gabão',
        'gh' => 'Gana', 'gr' => 'Grécia', 'gt' => 'Guatemala',
        'hn' => 'Honduras', 'hu' => 'Hungria', 'in' => 'Índia',
        'id' => 'Indonésia', 'ir' => 'Irã', 'iq' => 'Iraque',
        'ie' => 'Irlanda', 'is' => 'Islândia', 'il' => 'Israel',
        'it' => 'Itália', 'jm' => 'Jamaica', 'jp' => 'Japão',
        'ma' => 'Marrocos', 'mx' => 'México', 'ng' => 'Nigéria',
        'no' => 'Noruega', 'nz' => 'Nova Zelândia', 'nl' => 'Países Baixos',
        'pa' => 'Panamá', 'py' => 'Paraguai', 'pe' => 'Peru',
        'pl' => 'Polônia', 'pt' => 'Portugal', 'qa' => 'Catar',
        'gb' => 'Inglaterra', 'ro' => 'Romênia', 'ru' => 'Rússia',
        'sn' => 'Senegal', 'rs' => 'Sérvia', 'se' => 'Suécia',
        'ch' => 'Suíça', 'th' => 'Tailândia', 'tn' => 'Tunísia',
        'tr' => 'Turquia', 'ua' => 'Ucrânia', 'uy' => 'Uruguai',
        've' => 'Venezuela',
    ];
}

function getNomePais($codigo) {
    $paises = getPaises();
    return $paises[$codigo] ?? $codigo;
}
?>
