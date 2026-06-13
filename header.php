<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SYSTEM_NAME; ?> - Copa 2026</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flag-icons/css/flag-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&amp;display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        linktec: {
                            50: '#E3F2FD',
                            100: '#BBDEFB',
                            200: '#90CAF9',
                            300: '#64B5F6',
                            400: '#42A5F5',
                            500: '#2196F3',
                            600: '#1E88E5',
                            700: '#1976D2',
                            800: '#1565C0',
                            900: '#0D47A1',
                        },
                        accent: {
                            400: '#4ADE80',
                            500: '#22C55E',
                            600: '#16A34A',
                            700: '#15803D',
                        },
                        dark: {
                            500: '#313B58',
                            600: '#262D45',
                            700: '#1B2135',
                            800: '#151928',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        :root {
            --linktec-blue: #2196F3;
            --linktec-dark: #313B58;
            --linktec-accent: #22C55E;
        }
        body { font-family: 'Inter', sans-serif; }
        .glass {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -12px rgba(33,150,243,0.25);
        }
        .input-focus {
            transition: all 0.2s ease;
        }
        .input-focus:focus {
            border-color: #2196F3;
            box-shadow: 0 0 0 3px rgba(33,150,243,0.15);
            outline: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #2196F3 0%, #1E88E5 100%);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #1E88E5 0%, #1976D2 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(33,150,243,0.35);
        }
        .btn-accent {
            background: linear-gradient(135deg, #22C55E 0%, #16A34A 100%);
            transition: all 0.3s ease;
        }
        .btn-accent:hover {
            background: linear-gradient(135deg, #16A34A 0%, #15803D 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(34,197,94,0.35);
        }
        .gradient-hero {
            background: linear-gradient(135deg, #0D47A1 0%, #1976D2 30%, #2196F3 60%, #42A5F5 100%);
        }
        .score-input {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
        }
        .animate-in {
            animation: fadeInUp 0.5s ease forwards;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        .skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
        .stadium-pattern {
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(33,150,243,0.05) 0%, transparent 50%),
                radial-gradient(circle at 80% 50%, rgba(34,197,94,0.05) 0%, transparent 50%);
        }
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            opacity: 1;
        }
        .pulse-dot {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(34,197,94,0.4); }
            50% { box-shadow: 0 0 0 12px rgba(34,197,94,0); }
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Máscara CPF: 000.000.000-00
            const cpfInput = document.querySelector('input[name="cpf"]');
            if (cpfInput) {
                cpfInput.addEventListener('input', function(e) {
                    let v = e.target.value.replace(/\D/g, '');
                    v = v.substring(0, 11);
                    if (v.length > 9) v = v.replace(/^(\d{3})(\d{3})(\d{3})(\d{2})$/, '$1.$2.$3-$4');
                    else if (v.length > 6) v = v.replace(/^(\d{3})(\d{3})(\d{1,3})$/, '$1.$2.$3');
                    else if (v.length > 3) v = v.replace(/^(\d{3})(\d{1,3})$/, '$1.$2');
                    e.target.value = v;
                });
            }

            // Máscara WhatsApp: (00) 00000-0000
            const whatsappInput = document.querySelector('input[name="telefone"]');
            if (whatsappInput) {
                whatsappInput.addEventListener('input', function(e) {
                    let v = e.target.value.replace(/\D/g, '');
                    v = v.substring(0, 11);
                    if (v.length > 10) v = v.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1)$2$3');
                    else if (v.length > 6) v = v.replace(/^(\d{2})(\d{4})(\d{0,4})$/, '($1)$2$3');
                    else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,5})$/, '($1)$2');
                    else if (v.length > 0) v = v.replace(/^(\d{0,2})$/, '($1');
                    e.target.value = v;
                });
            }

            // Inicializar placar ao carregar
            if (typeof atualizarPlacar === 'function') atualizarPlacar();
        });

        // Confirmação ao enviar aposta
        function confirmarAposta() {
            return confirm('⚠️ Atenção! Após enviar, sua aposta NÃO poderá ser modificada.\n\nConfirme os dados:\n- Nome e CPF estão corretos?\n- Chave PIX é realmente sua?\n- Placar digitado está certo?\n\nDeseja realmente enviar sua aposta?');
        }

        // Desclassificar aposta (admin)
        function desclassificarAposta(id) {
            const motivo = prompt('Informe o motivo da desclassificação:');
            if (motivo && motivo.trim() !== '') {
                const tk = '<?php echo generateCSRFToken(); ?>';
                window.location.href = 'admin.php?desclassificar=' + id + '&motivo=' + encodeURIComponent(motivo.trim()) + '&tk=' + tk;
            }
        }

        // Atualizar placar dinamicamente ao selecionar jogo
        function atualizarPlacar() {
            const select = document.getElementById('select-jogo');
            if (!select) return;
            const opt = select.options[select.selectedIndex];
            const timeA = opt.getAttribute('data-time-a') || 'Time A';
            const timeB = opt.getAttribute('data-time-b') || 'Time B';
            const paisA = opt.getAttribute('data-pais-a') || '';
            const paisB = opt.getAttribute('data-pais-b') || '';

            // Nomes
            const elNomeA = document.getElementById('nome-time-a');
            const elNomeB = document.getElementById('nome-time-b');
            if (elNomeA) elNomeA.textContent = timeA;
            if (elNomeB) elNomeB.textContent = timeB;

            // Escudos/bandeiras no placar
            const escudoA = document.getElementById('escudo-a');
            const escudoB = document.getElementById('escudo-b');
            if (escudoA) {
                if (paisA) {
                    escudoA.innerHTML = '<span class=\"fi fi-' + paisA + ' rounded\" style=\"width:48px;height:32px;\"></span>';
                    escudoA.className = 'w-14 h-14 bg-white rounded-2xl shadow-sm flex items-center justify-center mx-auto mb-3 border border-gray-100';
                } else {
                    escudoA.innerHTML = '<i class=\"fas fa-shield-halved text-xl text-linktec-500\"></i>';
                }
            }
            if (escudoB) {
                if (paisB) {
                    escudoB.innerHTML = '<span class=\"fi fi-' + paisB + ' rounded\" style=\"width:48px;height:32px;\"></span>';
                    escudoB.className = 'w-14 h-14 bg-white rounded-2xl shadow-sm flex items-center justify-center mx-auto mb-3 border border-gray-100';
                } else {
                    escudoB.innerHTML = '<i class=\"fas fa-shield-halved text-xl text-accent-500\"></i>';
                }
            }

            // Bandeiras no preview
            const bandA = document.getElementById('bandeira-a');
            const bandB = document.getElementById('bandeira-b');
            if (bandA) {
                bandA.className = 'fi fi-' + paisA + ' rounded shadow-sm';
                bandA.style.display = paisA ? 'inline-block' : 'none';
                bandA.style.width = '40px';
                bandA.style.height = '28px';
            }
            if (bandB) {
                bandB.className = 'fi fi-' + paisB + ' rounded shadow-sm';
                bandB.style.display = paisB ? 'inline-block' : 'none';
                bandB.style.width = '40px';
                bandB.style.height = '28px';
            }
        }
    </script>
</head>
<body class="bg-gray-50 text-dark-500 antialiased min-h-screen flex flex-col">
    <!-- Navbar -->
    <nav class="gradient-hero text-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center h-16">
                <a href="index.php" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm group-hover:bg-white/30 transition">
                        <i class="fas fa-futbol text-xl"></i>
                    </div>
                    <div class="leading-tight">
                        <span class="text-lg font-extrabold tracking-tight">BOLÃO DA LINKTEC</span>
                        <span class="block text-[10px] text-white/70 font-medium tracking-widest uppercase">
                            Copa do Mundo 2026
                        </span>
                    </div>
                </a>
                <div class="flex items-center gap-1">
                    <a href="apostas.php" class="px-4 py-2 rounded-lg text-sm font-medium hover:bg-white/10 transition <?php echo basename($_SERVER['PHP_SELF']) == 'apostas.php' ? 'bg-white/15' : ''; ?>">
                        <i class="fas fa-trophy mr-1.5"></i> Resultados
                    </a>
                    <?php if(isLoggedIn()): ?>
                        <a href="admin.php" class="ml-2 px-4 py-2 bg-white/20 rounded-lg text-sm font-bold hover:bg-white/30 transition backdrop-blur-sm">
                            <i class="fas fa-lock mr-1.5"></i> Painel
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <main class="flex-1">
