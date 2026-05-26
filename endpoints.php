<?php
// ====================================================================
// CONTROLADOR CENTRAL DA API (ROUTING & CRUD) - NORTEVO
// ====================================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

// Captura inputs brutos da requisição (JSON body)
$rawInput = file_get_contents('php://input');
$requestData = json_decode($rawInput, true) ?? [];
$args = $requestData['args'] ?? [];

// Determina a ação pela URL (GET) ou pelo corpo do JSON (POST)
$action = $_GET['action'] ?? $requestData['action'] ?? '';

if (!$action) {
    echo json_encode(['success' => false, 'message' => 'Ação não especificada.']);
    exit;
}

// --------------------------------------------------------------------
// HELPER: Mapeamento de abas legadas para tabelas físicas do MySQL
// --------------------------------------------------------------------
$tabMap = [
    'Clientes'             => 'clientes',
    'Base de Atendimentos' => 'atendimentos',
    'Leads'                => 'leads',
    'Consultorias'         => 'consultorias',
    'Notas Fiscais'        => 'notas_fiscais',
    'Despesas'             => 'despesas',
    'Boletos'              => 'boletos',
    'Visitas'              => 'visitas',
    'Documentos'           => 'documentos',
    'Config'               => 'config',
    'Logs'                 => 'logs',
    'Usuarios'             => 'usuarios'
];

/**
 * Resolve o cliente_id a partir do Nome do Paciente ou CPF.
 * Se o cliente não existir, ele é cadastrado automaticamente com status 'Ativo'.
 */
function obterOuCriarClienteId(PDO $pdo, string $nome, string $cpf, ?int $usuario_id): int {
    if (!$nome) return 0;
    
    // Tenta buscar pelo CPF primeiro (se houver)
    if ($cpf) {
        $cpfLimpo = preg_replace('/\D/', '', $cpf);
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE cpf_cnpj = ?");
        $stmt->execute([$cpfLimpo]);
        $res = $stmt->fetch();
        if ($res) return (int)$res['id'];
    }
    
    // Tenta buscar pelo Nome
    $stmt = $pdo->prepare("SELECT id FROM clientes WHERE nome = ?");
    $stmt->execute([$nome]);
    $res = $stmt->fetch();
    if ($res) return (int)$res['id'];
    
    // Se não encontrou, cadastra um cliente básico automaticamente (mantendo compatibilidade com inserções diretas)
    $cpfLimpo = $cpf ? preg_replace('/\D/', '', $cpf) : 'AUTO_' . rand(100000, 999999);
    $stmt = $pdo->prepare("INSERT INTO clientes (nome, cpf_cnpj, status, usuario_criacao_id) VALUES (?, ?, 'Ativo', ?)");
    $stmt->execute([$nome, $cpfLimpo, $usuario_id]);
    return (int)$pdo->lastInsertId();
}

/**
 * Retorna o email do usuário a partir do ID.
 */
function obterEmailUsuario(PDO $pdo, ?int $id): string {
    if (!$id) return '';
    $stmt = $pdo->prepare("SELECT email FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $res = $stmt->fetch();
    return $res ? $res['email'] : '';
}

// --------------------------------------------------------------------
// ROTAS E EXECUÇÃO
// --------------------------------------------------------------------
try {
    $result = null;

    switch ($action) {
        
        // ==========================================
        // AUTENTICAÇÃO & CONTROLE DE SESSÃO
        // ==========================================
        case 'verificarLoginComSenha':
            $email = sanitizarValor($args[0] ?? '');
            $senha = $args[1] ?? '';
            $loginRes = verificarLogin($pdo, $email, $senha);
            $result = json_encode($loginRes);
            break;
            
        case 'verificarLoginFront':
            // Legado: verifica se o email está cadastrado
            $email = sanitizarValor($args[0] ?? '');
            $stmt = $pdo->prepare("SELECT role FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $userRow = $stmt->fetch();
            if (!$userRow) {
                $result = json_encode(['success' => false, 'message' => 'Acesso não autorizado. Este e-mail não possui permissão.']);
            } else {
                $result = json_encode(['success' => true, 'role' => $userRow['role']]);
            }
            break;

        case 'getUserProfileFront':
            if (isset($_SESSION['usuario_id'])) {
                $result = json_encode([
                    'nome' => $_SESSION['usuario_nome'] ?? '',
                    'email' => $_SESSION['usuario_email'],
                    'role' => $_SESSION['usuario_role'],
                    'fotoUrl' => $_SESSION['usuario_foto_url'] ?? ''
                ]);
            } else {
                $result = json_encode(['email' => '', 'role' => 'nao_autorizado']);
            }
            break;

        case 'logout':
            if (isset($_SESSION['usuario_id'])) {
                registrarLog($pdo, 'LOGOUT', "Usuário efetuou logout.");
            }
            session_destroy();
            $result = ['success' => true, 'message' => 'Sessão encerrada.'];
            break;

        // ==========================================
        // GERENCIAMENTO DE USUÁRIOS
        // ==========================================
        case 'adicionarUsuario':
            $user = verificarAcesso($pdo);
            if ($user['role'] !== 'admin' && $user['role'] !== 'desenvolvedor') {
                $result = json_encode(['success' => false, 'message' => 'Apenas administradores podem gerenciar usuários.']);
                break;
            }
            $nome = sanitizarValor($args[0] ?? '');
            $email = sanitizarValor($args[1] ?? '');
            $role = sanitizarValor($args[2] ?? 'usuario');
            $senha = $args[3] ?? '';
            $ativo = sanitizarValor($args[4] ?? 'SIM');
            $expira_em = !empty($args[5]) ? $args[5] : null;
            $foto_url = sanitizarValor($args[6] ?? '');
            
            // Verifica se usuário existe
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $result = json_encode(['success' => false, 'message' => 'E-mail já cadastrado.']);
                break;
            }
            
            $hash = password_hash($senha, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha_hash, role, ativo, expira_em, foto_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nome, $email, $hash, $role, $ativo, $expira_em, $foto_url]);
            
            registrarLog($pdo, 'CRIAR_USUARIO', "Criado usuário '$email' com a role '$role'");
            $result = json_encode(['success' => true, 'message' => 'Usuário adicionado com sucesso.']);
            break;

        case 'editarUsuario':
            $user = verificarAcesso($pdo);
            if ($user['role'] !== 'admin' && $user['role'] !== 'desenvolvedor') {
                $result = json_encode(['success' => false, 'message' => 'Apenas administradores podem gerenciar usuários.']);
                break;
            }
            $nome = sanitizarValor($args[0] ?? '');
            $email = sanitizarValor($args[1] ?? '');
            $role = sanitizarValor($args[2] ?? 'usuario');
            $senha = $args[3] ?? '';
            $ativo = sanitizarValor($args[4] ?? 'SIM');
            $expira_em = !empty($args[5]) ? $args[5] : null;
            $foto_url = sanitizarValor($args[6] ?? '');
            
            // Verifica se usuário existe
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $usuarioExistente = $stmt->fetch();
            if (!$usuarioExistente) {
                $result = json_encode(['success' => false, 'message' => 'Usuário não encontrado.']);
                break;
            }
            
            // Se uma nova senha for informada, faz o hash e atualiza ela
            if (!empty($senha)) {
                $hash = password_hash($senha, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, role = ?, senha_hash = ?, ativo = ?, expira_em = ?, foto_url = ? WHERE email = ?");
                $stmt->execute([$nome, $role, $hash, $ativo, $expira_em, $foto_url, $email]);
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, role = ?, ativo = ?, expira_em = ?, foto_url = ? WHERE email = ?");
                $stmt->execute([$nome, $role, $ativo, $expira_em, $foto_url, $email]);
            }
            
            registrarLog($pdo, 'EDITAR_USUARIO', "Atualizado usuário '$email'");
            $result = json_encode(['success' => true, 'message' => 'Usuário atualizado com sucesso.']);
            break;

        case 'getUsuarios':
            $user = verificarAcesso($pdo);
            $stmt = $pdo->query("SELECT nome, email, role, ativo, expira_em AS expira, foto_url AS fotoUrl, criado_em AS criadoEm FROM usuarios ORDER BY criado_em DESC");
            $usuarios = $stmt->fetchAll();
            $result = json_encode($usuarios);
            break;

        case 'excluirUsuario':
            $user = verificarAcesso($pdo);
            if ($user['role'] !== 'admin' && $user['role'] !== 'desenvolvedor') {
                $result = json_encode(['success' => false, 'message' => 'Apenas administradores podem gerenciar usuários.']);
                break;
            }
            $email = sanitizarValor($args[0] ?? '');
            
            // Previne auto-exclusão
            if ($email === $user['email']) {
                $result = json_encode(['success' => false, 'message' => 'Você não pode excluir sua própria conta conectada.']);
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                registrarLog($pdo, 'EXCLUIR_USUARIO', "Excluído usuário '$email'");
                $result = json_encode(['success' => true, 'message' => 'Usuário excluído com sucesso.']);
            } else {
                $result = json_encode(['success' => false, 'message' => 'Usuário não encontrado.']);
            }
            break;

        // ==========================================
        // CLIENTES
        // ==========================================
        case 'getClientes':
        case 'getClientesJSON':
            $user = verificarAcesso($pdo);
            $isAdminUser = ($user['role'] === 'admin' || $user['role'] === 'desenvolvedor');
            
            if ($isAdminUser) {
                $stmt = $pdo->query("SELECT c.*, u.email AS UsuarioCriacao FROM clientes c LEFT JOIN usuarios u ON c.usuario_criacao_id = u.id ORDER BY c.nome ASC");
            } else {
                $stmt = $pdo->prepare("SELECT c.*, u.email AS UsuarioCriacao FROM clientes c LEFT JOIN usuarios u ON c.usuario_criacao_id = u.id WHERE c.usuario_criacao_id = ? ORDER BY c.nome ASC");
                $stmt->execute([$user['id']]);
            }
            
            $clientes = $stmt->fetchAll();
            
            // Retorna no formato específico que o front-end original espera
            $mapped = array_map(function($c) {
                return [
                    'id' => $c['id'],
                    'nome' => $c['nome'],
                    'cpf' => $c['cpf_cnpj'],
                    'contato' => $c['telefone'],
                    'cidade' => $c['cidade'],
                    'documentoURL' => $c['documento_url'],
                    'ID' => $c['id'],
                    'Nome' => $c['nome'],
                    'CPF/CNPJ' => $c['cpf_cnpj'],
                    'Telefone' => $c['telefone'],
                    'Email' => $c['email'],
                    'Endereço' => $c['endereco'],
                    'Cidade' => $c['cidade'],
                    'Status' => $c['status'],
                    'DocumentoURL' => $c['documento_url'],
                    'Data Cadastro' => $c['data_cadastro'],
                    'UsuarioCriacao' => $c['UsuarioCriacao']
                ];
            }, $clientes);
            
            $result = ($action === 'getClientesJSON') ? json_encode($mapped) : $mapped;
            break;

        case 'saveCliente':
            $user = verificarAcesso($pdo);
            $clienteJson = $args[0] ?? '{}';
            $cliente = is_string($clienteJson) ? json_decode($clienteJson, true) : $clienteJson;
            
            $id = $cliente['id'] ?? $cliente['ID'] ?? null;
            $nome = sanitizarValor($cliente['nome'] ?? $cliente['Nome'] ?? '');
            $cpf = preg_replace('/\D/', '', $cliente['cpf'] ?? $cliente['CPF/CNPJ'] ?? '');
            $telefone = preg_replace('/\D/', '', $cliente['contato'] ?? $cliente['Telefone'] ?? '');
            $email = sanitizarValor($cliente['email'] ?? $cliente['Email'] ?? '');
            $endereco = sanitizarValor($cliente['endereco'] ?? $cliente['Endereço'] ?? '');
            $cidade = sanitizarValor($cliente['cidade'] ?? $cliente['Cidade'] ?? '');
            $status = sanitizarValor($cliente['status'] ?? $cliente['Status'] ?? 'Ativo');
            $documentoURL = sanitizarValor($cliente['documentoURL'] ?? $cliente['DocumentoURL'] ?? '');
            
            if (!$nome || !$cpf) {
                $result = json_encode(['success' => false, 'message' => 'Nome e CPF/CNPJ são obrigatórios.']);
                break;
            }

            if (!validarCPF($cpf)) {
                $result = json_encode(['success' => false, 'message' => 'CPF inválido. Verifique o número digitado.']);
                break;
            }
            
            $isAdminUser = ($user['role'] === 'admin' || $user['role'] === 'desenvolvedor');
            
            if ($id && $id !== '') {
                // Edição de Cliente
                // Verifica propriedade do registro se não for admin
                $stmt = $pdo->prepare("SELECT usuario_criacao_id FROM clientes WHERE id = ?");
                $stmt->execute([$id]);
                $clienteExistente = $stmt->fetch();
                
                if (!$clienteExistente) {
                    $result = json_encode(['success' => false, 'message' => 'Cliente não encontrado.']);
                    break;
                }
                
                if (!$isAdminUser && (int)$clienteExistente['usuario_criacao_id'] !== $user['id']) {
                    $result = json_encode(['success' => false, 'message' => 'Você não tem permissão para editar este cliente.']);
                    break;
                }
                
                $stmt = $pdo->prepare("UPDATE clientes SET nome = ?, cpf_cnpj = ?, telefone = ?, email = ?, endereco = ?, cidade = ?, status = ?, documento_url = ? WHERE id = ?");
                $stmt->execute([$nome, $cpf, $telefone, $email, $endereco, $cidade, $status, $documentoURL, $id]);
                
                registrarLog($pdo, 'EDITAR_CLIENTE', "ID: $id - Nome: $nome");
                $result = json_encode(['success' => true, 'message' => 'Cliente atualizado!']);
            } else {
                // Criação de Cliente
                // Verifica duplicidade de CPF
                $stmt = $pdo->prepare("SELECT id FROM clientes WHERE cpf_cnpj = ?");
                $stmt->execute([$cpf]);
                if ($stmt->fetch()) {
                    $result = json_encode(['success' => false, 'message' => 'CPF/CNPJ já cadastrado em nosso sistema.']);
                    break;
                }
                
                $stmt = $pdo->prepare("INSERT INTO clientes (nome, cpf_cnpj, telefone, email, endereco, cidade, status, documento_url, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nome, $cpf, $telefone, $email, $endereco, $cidade, $status, $documentoURL, $user['id']]);
                $newId = $pdo->lastInsertId();
                
                registrarLog($pdo, 'CRIAR_CLIENTE', "ID: $newId - Nome: $nome");
                $result = json_encode(['success' => true, 'message' => 'Cliente cadastrado!', 'id' => $newId]);
            }
            break;

        // ==========================================
        // CRUDS GENÉRICOS (Mapeamento Apps Script)
        // ==========================================
        case 'salvarRegistro':
            $user = verificarAcesso($pdo);
            $aba = $args[0] ?? '';
            $dadosJson = $args[1] ?? '{}';
            
            if (!isset($tabMap[$aba])) {
                $result = json_encode(['success' => false, 'message' => "Entidade '$aba' inválida ou não mapeada."]);
                break;
            }
            
            $tabela = $tabMap[$aba];
            $dados = is_string($dadosJson) ? json_decode($dadosJson, true) : $dadosJson;
            $isAdminUser = ($user['role'] === 'admin' || $user['role'] === 'desenvolvedor');
            
            // Sanitização de campos de texto genéricos
            foreach (['Nome do paciente', 'Descrição', 'Observações', 'Categoria', 'Interesse'] as $k) {
                if (isset($dados[$k])) $dados[$k] = sanitizarValor($dados[$k]);
            }
            
            // Determina chave primária baseado na entidade
            $idField = 'id';
            $legacyIdField = 'ID';
            if ($aba === 'Base de Atendimentos') $legacyIdField = 'ID do atendimento';
            elseif ($aba === 'Leads') $legacyIdField = 'ID';
            elseif ($aba === 'Consultorias') $legacyIdField = 'ID Consultoria';
            elseif ($aba === 'Notas Fiscais') $legacyIdField = 'ID Nota';
            elseif ($aba === 'Despesas') $legacyIdField = 'ID';
            
            $idExistente = $dados[$legacyIdField] ?? $dados['id'] ?? $dados['ID'] ?? null;
            
            // Converte valores numéricos monetários de string com vírgula para float
            foreach (['Valor', 'Valor da consulta', 'Valor NF', 'Valor pagamento 1', 'Valor pagamento 2'] as $vCol) {
                if (isset($dados[$vCol])) {
                    $dados[$vCol] = (float)str_replace(',', '.', str_replace('.', '', $dados[$vCol]));
                }
            }
            
            if ($idExistente && $idExistente !== '') {
                // EDIÇÃO DE REGISTRO
                // Verifica permissões sobre o registro
                $stmt = $pdo->prepare("SELECT usuario_criacao_id FROM $tabela WHERE id = ?");
                $stmt->execute([$idExistente]);
                $reg = $stmt->fetch();
                
                if (!$reg) {
                    $result = json_encode(['success' => false, 'message' => 'Registro não encontrado.']);
                    break;
                }
                
                if (!$isAdminUser && (int)$reg['usuario_criacao_id'] !== $user['id']) {
                    $result = json_encode(['success' => false, 'message' => 'Você não tem permissão para editar este registro.']);
                    break;
                }
                
                // Mapeamento e UPDATE físico relacional
                if ($tabela === 'atendimentos') {
                    $clienteId = obterOuCriarClienteId($pdo, $dados['Nome do paciente'] ?? '', $dados['CPF'] ?? '', $user['id']);
                    $stmt = $pdo->prepare("UPDATE atendimentos SET data_atendimento = ?, cliente_id = ?, tipo_atendimento = ?, plano = ?, forma_pagamento_1 = ?, valor_pagamento_1 = ?, forma_pagamento_2 = ?, valor_pagamento_2 = ?, valor_consulta = ?, origem_paciente = ?, indicacao = ?, indicado_por = ?, observacoes = ?, documento_url = ? WHERE id = ?");
                    $stmt->execute([
                        $dados['Data do atendimento'] ?? date('Y-m-d'),
                        $clienteId,
                        $dados['Tipo de atendimento'] ?? '',
                        $dados['Plano'] ?? '',
                        $dados['Forma de pagamento 1'] ?? '',
                        $dados['Valor pagamento 1'] ?? 0.00,
                        $dados['Forma de pagamento 2'] ?? '',
                        $dados['Valor pagamento 2'] ?? 0.00,
                        $dados['Valor da consulta'] ?? 0.00,
                        $dados['Origem do paciente'] ?? '',
                        $dados['Indicação'] ?? '',
                        $dados['Indicado por quem'] ?? '',
                        $dados['Observações'] ?? '',
                        $dados['DocumentoURL'] ?? '',
                        $idExistente
                    ]);
                } elseif ($tabela === 'leads') {
                    $stmt = $pdo->prepare("UPDATE leads SET data_lead = ?, origem_lead = ?, interesse = ?, qtd_recebidos = ?, qtd_agendados = ?, qtd_remarcados = ?, documento_url = ? WHERE id = ?");
                    $stmt->execute([
                        $dados['Data'] ?? date('Y-m-d'),
                        $dados['Origem do lead'] ?? '',
                        $dados['Interesse'] ?? '',
                        (int)($dados['Quantidade de leads recebidos no dia'] ?? 0),
                        (int)($dados['Quantidade de leads que agendaram consulta'] ?? 0),
                        (int)($dados['Quantidade de consultas remarcadas'] ?? 0),
                        $dados['DocumentoURL'] ?? '',
                        $idExistente
                    ]);
                } elseif ($tabela === 'consultorias') {
                    $clienteId = obterOuCriarClienteId($pdo, $dados['Nome do paciente'] ?? '', '', $user['id']);
                    $stmt = $pdo->prepare("UPDATE consultorias SET cliente_id = ?, tipo_consultoria = ?, data_inicio = ?, data_termino = ?, status = ?, documento_url = ? WHERE id = ?");
                    $stmt->execute([
                        $clienteId,
                        $dados['Tipo de consultoria'] ?? '',
                        $dados['Data de início'] ?? date('Y-m-d'),
                        !empty($dados['Data de término']) ? $dados['Data de término'] : null,
                        $dados['Status'] ?? 'Em Andamento',
                        $dados['DocumentoURL'] ?? '',
                        $idExistente
                    ]);
                } elseif ($tabela === 'notas_fiscais') {
                    $clienteId = obterOuCriarClienteId($pdo, $dados['Nome do Paciente'] ?? '', $dados['CPF'] ?? '', $user['id']);
                    $stmt = $pdo->prepare("UPDATE notas_fiscais SET data_registro = ?, cliente_id = ?, num_nf = ?, valor_nf = ?, data_emissao_nf = ?, status_nf = ?, documento_url = ? WHERE id = ?");
                    $stmt->execute([
                        $dados['Data Registro'] ?? date('Y-m-d'),
                        $clienteId,
                        $dados['Nº NF'] ?? '',
                        $dados['Valor NF'] ?? 0.00,
                        !empty($dados['Data Emissão da NF']) ? $dados['Data Emissão da NF'] : null,
                        $dados['Status NF'] ?? 'Pendente',
                        $dados['DocumentoURL'] ?? '',
                        $idExistente
                    ]);
                } elseif ($tabela === 'despesas') {
                    $stmt = $pdo->prepare("UPDATE despesas SET data_despesa = ?, categoria = ?, valor = ?, descricao = ?, documento_url = ? WHERE id = ?");
                    $stmt->execute([
                        $dados['Data'] ?? date('Y-m-d'),
                        $dados['Categoria'] ?? '',
                        $dados['Valor'] ?? 0.00,
                        $dados['Descrição'] ?? '',
                        $dados['DocumentoURL'] ?? '',
                        $idExistente
                    ]);
                } elseif ($tabela === 'boletos') {
                    $stmt = $pdo->prepare("UPDATE boletos SET cliente_id = ?, numero_boleto = ?, valor = ?, data_vencimento = ?, data_pagamento = ?, status = ?, arquivo_url = ?, observacoes = ? WHERE id = ?");
                    $stmt->execute([
                        (int)$dados['ID_Cliente'],
                        $dados['Número Boleto'] ?? '',
                        $dados['Valor'] ?? 0.00,
                        $dados['Data Vencimento'] ?? date('Y-m-d'),
                        !empty($dados['Data Pagamento']) ? $dados['Data Pagamento'] : null,
                        $dados['Status'] ?? 'Pendente',
                        $dados['ArquivoURL'] ?? '',
                        $dados['Observações'] ?? '',
                        $idExistente
                    ]);
                } elseif ($tabela === 'visitas') {
                    $stmt = $pdo->prepare("UPDATE visitas SET cliente_id = ?, data_visita = ?, tipo_visita = ?, local = ?, observacoes = ?, latitude = ?, longitude = ? WHERE id = ?");
                    $stmt->execute([
                        (int)$dados['ID_Cliente'],
                        $dados['Data Visita'] ?? date('Y-m-d H:i:s'),
                        $dados['Tipo Visita'] ?? '',
                        $dados['Local'] ?? '',
                        $dados['Observações'] ?? '',
                        !empty($dados['Latitude']) ? (float)$dados['Latitude'] : null,
                        !empty($dados['Longitude']) ? (float)$dados['Longitude'] : null,
                        $idExistente
                    ]);
                }
                
                registrarLog($pdo, 'EDITAR', "$aba - ID: $idExistente");
                $result = json_encode(['success' => true, 'message' => 'Registro atualizado!']);
            } else {
                // CRIAÇÃO DE REGISTRO
                if ($tabela === 'atendimentos') {
                    $clienteId = obterOuCriarClienteId($pdo, $dados['Nome do paciente'] ?? '', $dados['CPF'] ?? '', $user['id']);
                    $stmt = $pdo->prepare("INSERT INTO atendimentos (data_atendimento, cliente_id, tipo_atendimento, plano, forma_pagamento_1, valor_pagamento_1, forma_pagamento_2, valor_pagamento_2, valor_consulta, origem_paciente, indicacao, indicado_por, observacoes, documento_url, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $dados['Data do atendimento'] ?? date('Y-m-d'),
                        $clienteId,
                        $dados['Tipo de atendimento'] ?? '',
                        $dados['Plano'] ?? '',
                        $dados['Forma de pagamento 1'] ?? '',
                        $dados['Valor pagamento 1'] ?? 0.00,
                        $dados['Forma de pagamento 2'] ?? '',
                        $dados['Valor pagamento 2'] ?? 0.00,
                        $dados['Valor da consulta'] ?? 0.00,
                        $dados['Origem do paciente'] ?? '',
                        $dados['Indicação'] ?? '',
                        $dados['Indicado por quem'] ?? '',
                        $dados['Observações'] ?? '',
                        $dados['DocumentoURL'] ?? '',
                        $user['id']
                    ]);
                } elseif ($tabela === 'leads') {
                    $stmt = $pdo->prepare("INSERT INTO leads (data_lead, origem_lead, interesse, qtd_recebidos, qtd_agendados, qtd_remarcados, documento_url, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $dados['Data'] ?? date('Y-m-d'),
                        $dados['Origem do lead'] ?? '',
                        $dados['Interesse'] ?? '',
                        (int)($dados['Quantidade de leads recebidos no dia'] ?? 0),
                        (int)($dados['Quantidade de leads que agendaram consulta'] ?? 0),
                        (int)($dados['Quantidade de consultas remarcadas'] ?? 0),
                        $dados['DocumentoURL'] ?? '',
                        $user['id']
                    ]);
                } elseif ($tabela === 'consultorias') {
                    $clienteId = obterOuCriarClienteId($pdo, $dados['Nome do paciente'] ?? '', '', $user['id']);
                    $stmt = $pdo->prepare("INSERT INTO consultorias (cliente_id, tipo_consultoria, data_inicio, data_termino, status, documento_url, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $clienteId,
                        $dados['Tipo de consultoria'] ?? '',
                        $dados['Data de início'] ?? date('Y-m-d'),
                        !empty($dados['Data de término']) ? $dados['Data de término'] : null,
                        $dados['Status'] ?? 'Em Andamento',
                        $dados['DocumentoURL'] ?? '',
                        $user['id']
                    ]);
                } elseif ($tabela === 'notas_fiscais') {
                    $clienteId = obterOuCriarClienteId($pdo, $dados['Nome do Paciente'] ?? '', $dados['CPF'] ?? '', $user['id']);
                    $stmt = $pdo->prepare("INSERT INTO notas_fiscais (data_registro, cliente_id, num_nf, valor_nf, data_emissao_nf, status_nf, documento_url, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $dados['Data Registro'] ?? date('Y-m-d'),
                        $clienteId,
                        $dados['Nº NF'] ?? '',
                        $dados['Valor NF'] ?? 0.00,
                        !empty($dados['Data Emissão da NF']) ? $dados['Data Emissão da NF'] : null,
                        $dados['Status NF'] ?? 'Pendente',
                        $dados['DocumentoURL'] ?? '',
                        $user['id']
                    ]);
                } elseif ($tabela === 'despesas') {
                    $stmt = $pdo->prepare("INSERT INTO despesas (data_despesa, categoria, valor, descricao, documento_url, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $dados['Data'] ?? date('Y-m-d'),
                        $dados['Categoria'] ?? '',
                        $dados['Valor'] ?? 0.00,
                        $dados['Descrição'] ?? '',
                        $dados['DocumentoURL'] ?? '',
                        $user['id']
                    ]);
                } elseif ($tabela === 'boletos') {
                    $stmt = $pdo->prepare("INSERT INTO boletos (cliente_id, numero_boleto, valor, data_vencimento, data_pagamento, status, arquivo_url, observacoes, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        (int)$dados['ID_Cliente'],
                        $dados['Número Boleto'] ?? '',
                        $dados['Valor'] ?? 0.00,
                        $dados['Data Vencimento'] ?? date('Y-m-d'),
                        !empty($dados['Data Pagamento']) ? $dados['Data Pagamento'] : null,
                        $dados['Status'] ?? 'Pendente',
                        $dados['ArquivoURL'] ?? '',
                        $dados['Observações'] ?? '',
                        $user['id']
                    ]);
                } elseif ($tabela === 'visitas') {
                    $stmt = $pdo->prepare("INSERT INTO visitas (cliente_id, data_visita, tipo_visita, local, observacoes, latitude, longitude, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        (int)$dados['ID_Cliente'],
                        $dados['Data Visita'] ?? date('Y-m-d H:i:s'),
                        $dados['Tipo Visita'] ?? '',
                        $dados['Local'] ?? '',
                        $dados['Observações'] ?? '',
                        !empty($dados['Latitude']) ? (float)$dados['Latitude'] : null,
                        !empty($dados['Longitude']) ? (float)$dados['Longitude'] : null,
                        $user['id']
                    ]);
                }
                
                $newId = $pdo->lastInsertId();
                registrarLog($pdo, 'CRIAR', "$aba - ID: $newId");
                
                $msg = 'Registro salvo!';
                $alert = false;
                if ($tabela === 'atendimentos') {
                    $indicacaoVal = $dados['Indicação'] ?? '';
                    $indicadoPorVal = $dados['Indicado por quem'] ?? '';
                    if (($indicacaoVal === 'SIM' || $indicacaoVal === 'Sim' || $indicacaoVal === 'sim') && !empty($indicadoPorVal)) {
                        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM atendimentos WHERE indicado_por = ?");
                        $stmtCount->execute([$indicadoPorVal]);
                        $count = (int)$stmtCount->fetchColumn();
                        if ($count >= 5) {
                            $msg = "Registro salvo! O paciente '{$indicadoPorVal}' atingiu {$count} indicações e ganhou uma Consulta Grátis! 🎉";
                            $alert = true;
                        }
                    }
                }
                $result = json_encode(['success' => true, 'message' => $msg, 'id' => $newId, 'alert' => $alert]);
            }
            break;

        case 'excluirRegistro':
            $user = verificarAcesso($pdo);
            $aba = $args[0] ?? '';
            // No Apps Script legador passava o número da linha na planilha física.
            // Para mantermos 100% de transparência, nós vamos passar o ID REAL ou a LINHA.
            // O front-end legador mapeia os dados da tabela em uma array onde a linha corresponde ao index+2.
            // Nós podemos passar o ID físico direto! Vamos adaptar o front para enviar o ID, ou buscar o ID correspondente!
            // Para ser robusto: nós aceitaremos o ID diretamente nos parâmetros!
            $idRegistro = (int)($args[1] ?? 0);
            
            if (!isset($tabMap[$aba])) {
                $result = json_encode(['success' => false, 'message' => 'Aba inválida.']);
                break;
            }
            
            $tabela = $tabMap[$aba];
            $isAdminUser = ($user['role'] === 'admin' || $user['role'] === 'desenvolvedor');
            
            // Verifica permissões do usuário comum
            $stmt = $pdo->prepare("SELECT usuario_criacao_id FROM $tabela WHERE id = ?");
            $stmt->execute([$idRegistro]);
            $reg = $stmt->fetch();
            
            if (!$reg) {
                $result = json_encode(['success' => false, 'message' => 'Registro não encontrado para exclusão.']);
                break;
            }
            
            if (!$isAdminUser && (int)$reg['usuario_criacao_id'] !== $user['id']) {
                $result = json_encode(['success' => false, 'message' => 'Você não tem permissão para excluir este registro.']);
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM $tabela WHERE id = ?");
            $stmt->execute([$idRegistro]);
            
            registrarLog($pdo, 'EXCLUIR', "$aba - ID: $idRegistro");
            $result = json_encode(['success' => true, 'message' => 'Registro excluído com sucesso!']);
            break;

        // ==========================================
        // ALERTA DE CLIENTES SEM RETORNO
        // ==========================================
        case 'getPacientesSemRetorno':
            $user = verificarAcesso($pdo);
            $isAdminUser = ($user['role'] === 'admin' || $user['role'] === 'desenvolvedor');
            
            // Busca última consulta de cada cliente, que ocorreu a mais de 45 dias atrás
            // E o cliente foi criado pelo usuário atual (ou qualquer um se for admin)
            if ($isAdminUser) {
                $query = "
                    SELECT c.nome, MAX(a.data_atendimento) AS ultimaConsulta, DATEDIFF(CURDATE(), MAX(a.data_atendimento)) AS dias
                    FROM atendimentos a
                    INNER JOIN clientes c ON a.cliente_id = c.id
                    GROUP BY a.cliente_id, c.nome
                    HAVING dias > 45
                    ORDER BY dias DESC
                ";
                $stmt = $pdo->query($query);
            } else {
                $query = "
                    SELECT c.nome, MAX(a.data_atendimento) AS ultimaConsulta, DATEDIFF(CURDATE(), MAX(a.data_atendimento)) AS dias
                    FROM atendimentos a
                    INNER JOIN clientes c ON a.cliente_id = c.id
                    WHERE a.usuario_criacao_id = ?
                    GROUP BY a.cliente_id, c.nome
                    HAVING dias > 45
                    ORDER BY dias DESC
                ";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$user['id']]);
            }
            
            $ausentes = [];
            while ($row = $stmt->fetch()) {
                $dateFormatted = date('d/MM/yyyy', strtotime($row['ultimaConsulta']));
                $ausentes[] = [
                    'nome' => $row['nome'],
                    'ultimaConsulta' => date('d/m/Y', strtotime($row['ultimaConsulta'])),
                    'dias' => (int)$row['dias']
                ];
            }
            $result = $ausentes;
            break;

        // ==========================================
        // CONTADOR SEQUENCIAL DE NOTAS
        // ==========================================
        case 'getProximoNumeroSequencial':
            $user = verificarAcesso($pdo);
            $prefixo = sanitizarValor($args[0] ?? 'nota');
            $chave = 'seq_' . $prefixo;
            
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("SELECT valor FROM config WHERE chave = ? FOR UPDATE");
            $stmt->execute([$chave]);
            $res = $stmt->fetch();
            
            if ($res) {
                $proxValor = (int)$res['valor'] + 1;
                $stmt = $pdo->prepare("UPDATE config SET valor = ? WHERE chave = ?");
                $stmt->execute([$proxValor, $chave]);
            } else {
                $proxValor = 1;
                $stmt = $pdo->prepare("INSERT INTO config (chave, valor) VALUES (?, ?)");
                $stmt->execute([$chave, $proxValor]);
            }
            
            $pdo->commit();
            $result = $proxValor;
            break;

        // ==========================================
        // PROCESSAMENTO DE DASHBOARD EM ALTA VELOCIDADE
        // ==========================================
        case 'getDadosDashboardComFiltro':
            $user = verificarAcesso($pdo);
            $mes = (int)($args[0] ?? 0);
            $ano = (int)($args[1] ?? date('Y'));
            
            $isAdminUser = ($user['role'] === 'admin' || $user['role'] === 'desenvolvedor');
            $userId = $user['id'];
            
            // Filtros de usuário comum para segurança row-level
            $whereUser = $isAdminUser ? "" : " AND usuario_criacao_id = $userId ";
            $whereUserWhere = $isAdminUser ? "" : " WHERE usuario_criacao_id = $userId ";
            
            // 1. Atendimentos
            $queryAtendimentos = "SELECT a.*, c.nome AS `Nome do paciente`, c.cpf_cnpj AS CPF, c.cidade AS Cidade, u.email AS UsuarioCriacao 
                                  FROM atendimentos a 
                                  INNER JOIN clientes c ON a.cliente_id = c.id
                                  LEFT JOIN usuarios u ON a.usuario_criacao_id = u.id" . 
                                  ($isAdminUser ? "" : " WHERE a.usuario_criacao_id = $userId") . 
                                  " ORDER BY a.data_atendimento DESC";
            $stmt = $pdo->query($queryAtendimentos);
            $atendimentos = $stmt->fetchAll();
            
            // Formata datas
            foreach ($atendimentos as &$a) {
                $a['Data do atendimento'] = $a['data_atendimento'];
                $a['Tipo de atendimento'] = $a['tipo_atendimento'];
                $a['Plano'] = $a['plano'];
                $a['Forma de pagamento 1'] = $a['forma_pagamento_1'];
                $a['Valor pagamento 1'] = $a['valor_pagamento_1'];
                $a['Forma de pagamento 2'] = $a['forma_pagamento_2'];
                $a['Valor pagamento 2'] = $a['valor_pagamento_2'];
                $a['Valor da consulta'] = $a['valor_consulta'];
                $a['Origem do paciente'] = $a['origem_paciente'];
                $a['Indicação'] = $a['indicacao'];
                $a['Indicado por quem'] = $a['indicado_por'];
                $a['Observações'] = $a['observacoes'];
                $a['DocumentoURL'] = $a['documento_url'];
                // ID Mapeado
                $a['ID do atendimento'] = $a['id'];
            }
            
            // 2. Leads
            $queryLeads = "SELECT l.*, u.email AS UsuarioCriacao FROM leads l LEFT JOIN usuarios u ON l.usuario_criacao_id = u.id" . $whereUserWhere . " ORDER BY l.data_lead DESC";
            $stmt = $pdo->query($queryLeads);
            $leads = $stmt->fetchAll();
            foreach ($leads as &$l) {
                $l['ID'] = $l['id'];
                $l['Data'] = $l['data_lead'];
                $l['Origem do lead'] = $l['origem_lead'];
                $l['Interesse'] = $l['interesse'];
                $l['Quantidade de leads recebidos no dia'] = $l['qtd_recebidos'];
                $l['Quantidade de leads que agendaram consulta'] = $l['qtd_agendados'];
                $l['Quantidade de consultas remarcadas'] = $l['qtd_remarcados'];
                $l['DocumentoURL'] = $l['documento_url'];
            }
            
            // 3. Consultorias
            $queryConsultorias = "SELECT cs.*, c.nome AS `Nome do paciente`, u.email AS UsuarioCriacao 
                                  FROM consultorias cs 
                                  INNER JOIN clientes c ON cs.cliente_id = c.id
                                  LEFT JOIN usuarios u ON cs.usuario_criacao_id = u.id" . 
                                  ($isAdminUser ? "" : " WHERE cs.usuario_criacao_id = $userId") . 
                                  " ORDER BY cs.data_inicio DESC";
            $stmt = $pdo->query($queryConsultorias);
            $consultorias = $stmt->fetchAll();
            foreach ($consultorias as &$c) {
                $c['ID Consultoria'] = $c['id'];
                $c['Tipo de consultoria'] = $c['tipo_consultoria'];
                $c['Data de início'] = $c['data_inicio'];
                $c['Data de término'] = $c['data_termino'];
                $c['Status'] = $c['status'];
                $c['DocumentoURL'] = $c['documento_url'];
            }

            // 4. Notas Fiscais
            $queryNFs = "SELECT nf.*, c.nome AS `Nome do Paciente`, c.cpf_cnpj AS CPF, c.cidade AS Cidade, u.email AS UsuarioCriacao 
                         FROM notas_fiscais nf 
                         INNER JOIN clientes c ON nf.cliente_id = c.id
                         LEFT JOIN usuarios u ON nf.usuario_criacao_id = u.id" . 
                         ($isAdminUser ? "" : " WHERE nf.usuario_criacao_id = $userId") . 
                         " ORDER BY nf.data_registro DESC";
            $stmt = $pdo->query($queryNFs);
            $notasFiscais = $stmt->fetchAll();
            foreach ($notasFiscais as &$nf) {
                $nf['ID Nota'] = $nf['id'];
                $nf['Data Registro'] = $nf['data_registro'];
                $nf['Nº NF'] = $nf['num_nf'];
                $nf['Valor NF'] = $nf['valor_nf'];
                $nf['Data Emissão da NF'] = $nf['data_emissao_nf'];
                $nf['Status NF'] = $nf['status_nf'];
                $nf['DocumentoURL'] = $nf['documento_url'];
            }
            
            // 5. Despesas
            $queryDespesas = "SELECT d.*, u.email AS UsuarioCriacao FROM despesas d LEFT JOIN usuarios u ON d.usuario_criacao_id = u.id" . $whereUserWhere . " ORDER BY d.data_despesa DESC";
            $stmt = $pdo->query($queryDespesas);
            $despesas = $stmt->fetchAll();
            foreach ($despesas as &$d) {
                $d['ID'] = $d['id'];
                $d['Data'] = $d['data_despesa'];
                $d['Categoria'] = $d['categoria'];
                $d['Valor'] = $d['valor'];
                $d['Descrição'] = $d['descricao'];
                $d['Data Cadastro'] = $d['criado_em'];
                $d['DocumentoURL'] = $d['documento_url'];
            }

            // 6. Estatísticas Consolidadas do Mês Selecionado (ou tudo do ano se mes for 0)
            $whereFiltroA = $isAdminUser ? " WHERE 1=1 " : " WHERE a.usuario_criacao_id = $userId ";
            $whereFiltroD = $isAdminUser ? " WHERE 1=1 " : " WHERE d.usuario_criacao_id = $userId ";
            $whereFiltroL = $isAdminUser ? " WHERE 1=1 " : " WHERE l.usuario_criacao_id = $userId ";
            
            if ($mes > 0) {
                $whereFiltroA .= " AND MONTH(a.data_atendimento) = $mes AND YEAR(a.data_atendimento) = $ano ";
                $whereFiltroD .= " AND MONTH(d.data_despesa) = $mes AND YEAR(d.data_despesa) = $ano ";
                $whereFiltroL .= " AND MONTH(l.data_lead) = $mes AND YEAR(l.data_lead) = $ano ";
            } else {
                $whereFiltroA .= " AND YEAR(a.data_atendimento) = $ano ";
                $whereFiltroD .= " AND YEAR(d.data_despesa) = $ano ";
                $whereFiltroL .= " AND YEAR(l.data_lead) = $ano ";
            }
            
            // Total clientes total
            $stmt = $pdo->query("SELECT COUNT(*) FROM clientes" . $whereUserWhere);
            $totalClientes = (int)$stmt->fetchColumn();
            
            // Total atendimentos no período
            $stmt = $pdo->query("SELECT COUNT(*) FROM atendimentos a" . $whereFiltroA);
            $totalAtendimentosMes = (int)$stmt->fetchColumn();
            
            // Faturamento (soma atendimentos)
            $stmt = $pdo->query("SELECT SUM(a.valor_consulta) FROM atendimentos a" . $whereFiltroA);
            $faturamentoMes = (float)($stmt->fetchColumn() ?? 0.00);
            
            // Despesas
            $stmt = $pdo->query("SELECT SUM(d.valor) FROM despesas d" . $whereFiltroD);
            $despesasMes = (float)($stmt->fetchColumn() ?? 0.00);
            
            $lucroMes = $faturamentoMes - $despesasMes;
            
            // Origem dos Leads (Global)
            $stmt = $pdo->query("SELECT origem_lead, SUM(qtd_recebidos) as total FROM leads l " . ($isAdminUser ? "" : " WHERE l.usuario_criacao_id = $userId ") . " GROUP BY origem_lead");
            $origemLeads = [];
            while ($row = $stmt->fetch()) {
                $origemLeads[$row['origem_lead'] ?: 'OUTROS'] = (int)$row['total'];
            }
            
            // Atendimentos por Mês (Ano corrente)
            $atendimentosPorMes = array_fill(0, 12, 0);
            $stmt = $pdo->prepare("SELECT MONTH(a.data_atendimento) as mesNum, COUNT(*) as total FROM atendimentos a WHERE YEAR(a.data_atendimento) = ? " . ($isAdminUser ? "" : " AND a.usuario_criacao_id = ? ") . " GROUP BY mesNum");
            if ($isAdminUser) $stmt->execute([$ano]);
            else $stmt->execute([$ano, $userId]);
            while ($row = $stmt->fetch()) {
                $atendimentosPorMes[(int)$row['mesNum'] - 1] = (int)$row['total'];
            }
            
            // Lucro Acumulado por Mês (Ano corrente)
            $lucroAcumulado = array_fill(0, 12, 0.00);
            // Busca Faturamento por mês
            $faturamentosMesa = array_fill(0, 12, 0.00);
            $stmt = $pdo->prepare("SELECT MONTH(a.data_atendimento) as mesNum, SUM(a.valor_consulta) as total FROM atendimentos a WHERE YEAR(a.data_atendimento) = ? " . ($isAdminUser ? "" : " AND a.usuario_criacao_id = ? ") . " GROUP BY mesNum");
            if ($isAdminUser) $stmt->execute([$ano]);
            else $stmt->execute([$ano, $userId]);
            while ($row = $stmt->fetch()) {
                $faturamentosMesa[(int)$row['mesNum'] - 1] = (float)$row['total'];
            }
            // Busca Despesas por mês
            $despesasMesa = array_fill(0, 12, 0.00);
            $stmt = $pdo->prepare("SELECT MONTH(d.data_despesa) as mesNum, SUM(d.valor) as total FROM despesas d WHERE YEAR(d.data_despesa) = ? " . ($isAdminUser ? "" : " AND d.usuario_criacao_id = ? ") . " GROUP BY mesNum");
            if ($isAdminUser) $stmt->execute([$ano]);
            else $stmt->execute([$ano, $userId]);
            while ($row = $stmt->fetch()) {
                $despesasMesa[(int)$row['mesNum'] - 1] = (float)$row['total'];
            }
            // Calcula o lucro por mês
            for ($i = 0; $i < 12; $i++) {
                $lucroAcumulado[$i] = $faturamentosMesa[$i] - $despesasMesa[$i];
            }
            
            // Despesas por Categoria
            $despesasPorCategoria = [];
            $stmt = $pdo->query("SELECT d.categoria, SUM(d.valor) as total FROM despesas d" . $whereFiltroD . " GROUP BY d.categoria");
            while ($row = $stmt->fetch()) {
                $despesasPorCategoria[$row['categoria'] ?: 'OUTROS'] = (float)$row['total'];
            }
            
            // Consultorias Premium vs Normal
            $stmt = $pdo->query("SELECT tipo_consultoria, COUNT(*) as total FROM consultorias cs " . ($isAdminUser ? "" : " WHERE cs.usuario_criacao_id = $userId ") . " GROUP BY tipo_consultoria");
            $consultoriasPremium = 0;
            $consultoriasNormal = 0;
            while ($row = $stmt->fetch()) {
                if (trim(strtoupper($row['tipo_consultoria'])) === 'CONSULTORIA PREMIUM') {
                    $consultoriasPremium += (int)$row['total'];
                } else {
                    $consultoriasNormal += (int)$row['total'];
                }
            }
            
            // Consultorias Início por Mês
            $consultoriasInicioPorMes = array_fill(0, 12, 0);
            $stmt = $pdo->prepare("SELECT MONTH(cs.data_inicio) as mesNum, COUNT(*) as total FROM consultorias cs WHERE YEAR(cs.data_inicio) = ? " . ($isAdminUser ? "" : " AND cs.usuario_criacao_id = ? ") . " GROUP BY mesNum");
            if ($isAdminUser) $stmt->execute([$ano]);
            else $stmt->execute([$ano, $userId]);
            while ($row = $stmt->fetch()) {
                $consultoriasInicioPorMes[(int)$row['mesNum'] - 1] = (int)$row['total'];
            }
            
            // Clientes Novos vs Recorrentes (Integridade e velocidade via query de agrupamento)
            $stmt = $pdo->query("
                SELECT 
                    SUM(CASE WHEN cnt = 1 THEN 1 ELSE 0 END) as novos,
                    SUM(CASE WHEN cnt > 1 THEN 1 ELSE 0 END) as recorrentes
                FROM (
                    SELECT cliente_id, COUNT(*) as cnt 
                    FROM atendimentos 
                    GROUP BY cliente_id
                ) as counts
            ");
            $counts = $stmt->fetch();
            $clientesNovos = (int)($counts['novos'] ?? 0);
            $clientesRecorrentes = (int)($counts['recorrentes'] ?? 0);
            
            // Métricas rápidas (Leads recebidos e agendados no mês atual)
            $hoje = date('Y-m-d');
            $mesAtual = date('m');
            $anoAtual = date('Y');
            
            $stmt = $pdo->query("SELECT SUM(qtd_recebidos) FROM leads WHERE MONTH(data_lead) = '$mesAtual' AND YEAR(data_lead) = '$anoAtual' " . ($isAdminUser ? "" : " AND usuario_criacao_id = $userId "));
            $leadsMes = (int)($stmt->fetchColumn() ?? 0);
            
            $stmt = $pdo->query("SELECT SUM(qtd_agendados) FROM leads WHERE MONTH(data_lead) = '$mesAtual' AND YEAR(data_lead) = '$anoAtual' " . ($isAdminUser ? "" : " AND usuario_criacao_id = $userId "));
            $consultasAgendadasMes = (int)($stmt->fetchColumn() ?? 0);
            
            $taxaConversao = $leadsMes > 0 ? ($consultasAgendadasMes / $leadsMes) * 100 : 0.00;
            
            // Ocupação estimada (Ex: total atendimentos do mês dividido por uma capacidade de 100)
            $taxaOcupacao = min(100.00, ($totalAtendimentosMes / 100) * 100);
            
            // Resposta JSON final
            $result = json_encode([
                'success' => true,
                'data' => [
                    'Base de Atendimentos'     => $atendimentos,
                    'Consultorias'             => $consultorias,
                    'Despesas'                 => $despesas,
                    'Leads'                    => $leads,
                    'Notas Fiscais'            => $notasFiscais,
                    'totalClientes'            => $totalClientes,
                    'totalAtendimentosMes'     => $totalAtendimentosMes,
                    'faturamentoMes'           => $faturamentoMes,
                    'lucroMes'                 => $lucroMes,
                    'origemLeads'              => $origemLeads,
                    'atendimentosPorMes'       => $atendimentosPorMes,
                    'lucroAcumulado'           => $lucroAcumulado,
                    'despesasPorCategoria'     => $despesasPorCategoria,
                    'consultoriasPremium'      => $consultoriasPremium,
                    'consultoriasNormal'       => $consultoriasNormal,
                    'consultoriasInicioPorMes' => $consultoriasInicioPorMes,
                    'clientesNovos'            => $clientesNovos,
                    'clientesRecorrentes'      => $clientesRecorrentes,
                    'atendimentosMes'          => $totalAtendimentosMes,
                    'atendimentosAno'          => $totalAtendimentosMes, // Simplificado para o escopo
                    'leadsMes'                 => $leadsMes,
                    'taxaConversao'            => $taxaConversao,
                    'taxaOcupacao'             => $taxaOcupacao,
                    'pacientesNovos'           => $clientesNovos,
                    'pacientesRecorrentes'     => $clientesRecorrentes
                ]
            ]);
            break;

        // ==========================================
        // EXPORTAÇÕES (APENAS ADMINISTRADORES)
        // ==========================================
        case 'exportarCSV':
            $user = verificarAcesso($pdo);
            if ($user['role'] !== 'admin' && $user['role'] !== 'desenvolvedor') {
                $result = json_encode(['success' => false, 'message' => 'Acesso negado. Apenas administradores podem exportar CSV.']);
                break;
            }
            $aba = $args[0] ?? '';
            if (!isset($tabMap[$aba])) {
                $result = json_encode(['success' => false, 'message' => 'Aba não encontrada para exportação.']);
                break;
            }
            $tabela = $tabMap[$aba];
            $stmt = $pdo->query("SELECT * FROM $tabela");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($rows)) {
                $result = json_encode(['success' => false, 'message' => 'Nenhum dado encontrado para esta aba.']);
                break;
            }
            
            // Gera CSV em memória
            $output = fopen('php://temp', 'r+');
            // Escreve cabeçalhos
            fputcsv($output, array_keys($rows[0]));
            foreach ($rows as $row) {
                fputcsv($output, $row);
            }
            rewind($output);
            $csvContent = stream_get_contents($output);
            fclose($output);
            
            $base64 = base64_encode($csvContent);
            
            registrarLog($pdo, 'EXPORTAR_CSV', "Tabela '$aba' exportada.");
            
            $result = json_encode([
                'success' => true,
                'data' => $base64,
                'filename' => "{$aba}_" . date('Ymd_His') . ".csv"
            ]);
            break;

        case 'baixarExcelBase64':
            // Simulação de backup completo do banco de dados (retorna dump SQL completo em base64)
            $user = verificarAcesso($pdo);
            if ($user['role'] !== 'admin' && $user['role'] !== 'desenvolvedor') {
                $result = json_encode(['success' => false, 'message' => 'Apenas administradores podem exportar a base completa.']);
                break;
            }
            
            // Backup simplificado estruturado em texto plano
            $backupText = "-- NortEvo Backup SQL\n-- Gerado em " . date('Y-m-d H:i:s') . "\n\n";
            foreach ($tabMap as $aba => $tabela) {
                $backupText .= "-- Tabela $tabela\n";
                $stmt = $pdo->query("SELECT * FROM $tabela");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $cols = array_keys($row);
                    $vals = array_map(function($v) use ($pdo) {
                        return $v === null ? 'NULL' : $pdo->quote($v);
                    }, array_values($row));
                    $backupText .= "INSERT INTO $tabela (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
                }
                $backupText .= "\n";
            }
            
            $base64 = base64_encode($backupText);
            registrarLog($pdo, 'EXPORTAR_BACKUP', "Backup total do banco gerado.");
            
            $result = json_encode([
                'success' => true,
                'data' => $base64,
                'filename' => "NortEvo_Backup_Completo_" . date('Ymd_His') . ".sql"
            ]);
            break;

        // ==========================================
        // RESET COMPLETO DE PLANILHA
        // ==========================================
        case 'resetPlanilha':
            $user = verificarAcesso($pdo);
            if ($user['role'] !== 'admin' && $user['role'] !== 'desenvolvedor') {
                $result = "Acesso negado. Apenas administradores podem resetar o banco.";
                break;
            }
            
            // Executa truncamento limpo das tabelas respeitando integridade de FK
            $pdo->query("SET FOREIGN_KEY_CHECKS = 0;");
            foreach ($tabMap as $aba => $tabela) {
                if ($tabela !== 'usuarios') { // Preserva usuários para manter login do administrador
                    $pdo->query("TRUNCATE TABLE $tabela;");
                }
            }
            
            // Restaura configurações padrão e o primeiro cliente de teste
            $pdo->query("INSERT INTO config (chave, valor) VALUES ('seq_nota', '1') ON DUPLICATE KEY UPDATE valor = '1';");
            $pdo->query("INSERT INTO clientes (id, nome, cpf_cnpj, telefone, email, endereco, cidade, status, usuario_criacao_id) 
                         VALUES (1, 'WHILLIAMS CASTRO', '01202683291', '94981459500', 'whilliams.castro@ess.adm.br', 
                                 'Rua: G11 qd:32g lt:34 cidade jardim', 'Canaã dos Carajás', 'Ativo', {$user['id']});");
            $pdo->query("SET FOREIGN_KEY_CHECKS = 1;");
            
            registrarLog($pdo, 'RESET', "O banco de dados foi resetado pelo administrador.");
            $result = "Planilha (banco de dados) resetada com sucesso!";
            break;

        default:
            echo json_encode(['success' => false, 'message' => "Ação '$action' não reconhecida."]);
            exit;
    }

    // Retorna resposta JSON encapsulada
    echo json_encode([
        'success' => true,
        'result' => $result
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro interno de banco de dados: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro interno do sistema: ' . $e->getMessage()
    ]);
}
