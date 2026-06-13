<?php
$db = new PDO('sqlite:database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Tabela de Jogos
$db->exec("CREATE TABLE IF NOT EXISTS jogos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    time_a TEXT NOT NULL,
    time_b TEXT NOT NULL,
    data_hora DATETIME NOT NULL,
    resultado_a INTEGER DEFAULT NULL,
    resultado_b INTEGER DEFAULT NULL,
    pais_a TEXT DEFAULT NULL,
    pais_b TEXT DEFAULT NULL,
    ativo INTEGER DEFAULT 1
)");

// Migração: adicionar colunas se não existirem (para bancos já criados)
$cols = $db->query("PRAGMA table_info('jogos')")->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('pais_a', $cols)) $db->exec("ALTER TABLE jogos ADD COLUMN pais_a TEXT DEFAULT NULL");
if (!in_array('pais_b', $cols)) $db->exec("ALTER TABLE jogos ADD COLUMN pais_b TEXT DEFAULT NULL");
if (!in_array('ativo', $cols)) $db->exec("ALTER TABLE jogos ADD COLUMN ativo INTEGER DEFAULT 1");

$colsApostas = $db->query("PRAGMA table_info('apostas')")->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('pago', $colsApostas)) $db->exec("ALTER TABLE apostas ADD COLUMN pago INTEGER DEFAULT 0");
if (!in_array('desclassificado', $colsApostas)) $db->exec("ALTER TABLE apostas ADD COLUMN desclassificado INTEGER DEFAULT 0");
if (!in_array('motivo_desclassificacao', $colsApostas)) $db->exec("ALTER TABLE apostas ADD COLUMN motivo_desclassificacao TEXT DEFAULT NULL");

// Tabela de Participantes
$db->exec("CREATE TABLE IF NOT EXISTS participantes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    cpf TEXT NOT NULL,
    telefone TEXT NOT NULL,
    cidade TEXT NOT NULL,
    chave_pix TEXT NOT NULL,
    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(cpf)
)");

// Tabela de Apostas
$db->exec("CREATE TABLE IF NOT EXISTS apostas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    participante_id INTEGER NOT NULL,
    jogo_id INTEGER NOT NULL,
    palpite_a INTEGER NOT NULL,
    palpite_b INTEGER NOT NULL,
    data_aposta DATETIME DEFAULT CURRENT_TIMESTAMP,
    pago INTEGER DEFAULT 0,
    desclassificado INTEGER DEFAULT 0,
    motivo_desclassificacao TEXT DEFAULT NULL,
    UNIQUE(participante_id, jogo_id),
    FOREIGN KEY (participante_id) REFERENCES participantes(id),
    FOREIGN KEY (jogo_id) REFERENCES jogos(id)
)");

// Tabela de Admin
$db->exec("CREATE TABLE IF NOT EXISTS admins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario TEXT NOT NULL UNIQUE,
    senha TEXT NOT NULL
)");

// Tabela de Configurações (Prêmio)
$db->exec("CREATE TABLE IF NOT EXISTS configuracoes (
    chave TEXT PRIMARY KEY,
    valor TEXT
)");

// Inserir configurações padrão
$db->exec("INSERT OR IGNORE INTO configuracoes (chave, valor) VALUES ('valor_premio', '100.00')");
$db->exec("INSERT OR IGNORE INTO configuracoes (chave, valor) VALUES ('descricao_premio', 'Prêmio para quem acertar o placar exato!')");
$db->exec("INSERT OR IGNORE INTO configuracoes (chave, valor) VALUES ('regras_termos', '')");

// Inserir admin padrão (senha: admin)
$senha_hash = password_hash('admin', PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT OR IGNORE INTO admins (usuario, senha) VALUES (?, ?)");
$stmt->execute(['admin', $senha_hash]);

echo "Banco de dados inicializado com sucesso!\n";
?>
