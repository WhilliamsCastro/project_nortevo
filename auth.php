<?php
// ====================================================================
// AUTENTICAÇÃO, CONTROLE DE ACESSO E SEGURANÇA - NORTEVO
// ====================================================================

// Configura cookies de sessão seguros
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Registra um log de auditoria no banco de dados.
 */
function registrarLog(PDO $pdo, string $acao, string $detalhes): void {
    try {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        
        $stmt = $pdo->prepare("INSERT INTO logs (usuario_id, acao, detalhes, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$usuario_id, $acao, $detalhes, $ip]);
    } catch (Exception $e) {
        // Ignora falhas de log silenciosamente para evitar quebras em transações críticas
    }
}

/**
 * Retorna o perfil do usuário logado na sessão ou lança exceção.
 */
function verificarAcesso(PDO $pdo): array {
    if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_email'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Sessão expirada ou acesso negado. Faça login novamente.'
        ]);
        exit;
    }
    
    return [
        'id' => $_SESSION['usuario_id'],
        'email' => $_SESSION['usuario_email'],
        'role' => $_SESSION['usuario_role']
    ];
}

/**
 * Verifica se o usuário logado tem a role de administrador ou desenvolvedor.
 */
function isAdmin(): bool {
    return isset($_SESSION['usuario_role']) && ($_SESSION['usuario_role'] === 'admin' || $_SESSION['usuario_role'] === 'desenvolvedor');
}

/**
 * Sanitiza valores contra injeção de fórmulas e XSS.
 */
function sanitizarValor($valor) {
    if (!is_string($valor)) return $valor;
    
    // Remove tags HTML e caracteres maliciosos básicos para XSS
    $valor = strip_tags($valor);
    
    // Previne injeção de fórmulas de planilhas se exportados futuramente
    if (in_array(substr($valor, 0, 1), ['=', '+', '-', '@'])) {
        return "'" . $valor;
    }
    
    return trim($valor);
}

/**
 * Verifica login por email e senha.
 * Se for desenvolvedor, permite login sem senha.
 */
function verificarLogin(PDO $pdo, string $email, string $senha): array {
    $stmt = $pdo->prepare("SELECT id, nome, email, senha_hash, role, ativo, expira_em, foto_url FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();
    
    if (!$usuario) {
        return ['success' => false, 'message' => 'Usuário não cadastrado ou e-mail inválido.'];
    }
    
    // Usuários com papel 'desenvolvedor' entram sem senha e ignoram inatividade/expiração
    if ($usuario['role'] !== 'desenvolvedor') {
        // Verifica se o usuário está ativo
        if (isset($usuario['ativo']) && strtoupper($usuario['ativo']) !== 'SIM') {
            return ['success' => false, 'message' => '⚠️ Usuário inativo. Contate o Administrador.'];
        }
        
        // Verifica se o acesso individual expirou
        if (!empty($usuario['expira_em'])) {
            $hoje = date('Y-m-d');
            if ($usuario['expira_em'] < $hoje) {
                return ['success' => false, 'message' => '⚠️ Seu acesso individual expirou. Contate o Desenvolvedor.'];
            }
        }

        if (!password_verify($senha, $usuario['senha_hash'])) {
            return ['success' => false, 'message' => 'Senha incorreta.'];
        }
    }
    
    // Regenera ID da sessão para evitar fixação de sessão
    session_regenerate_id(true);
    
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'] ?? '';
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_role'] = $usuario['role'];
    $_SESSION['usuario_foto_url'] = $usuario['foto_url'] ?? '';
    
    registrarLog($pdo, 'LOGIN', "Usuário efetuou login com sucesso.");
    
    return [
        'success' => true,
        'role' => $usuario['role'],
        'email' => $usuario['email']
    ];
}

/**
 * Valida os dígitos verificadores de um CPF.
 */
function validarCPF(string $cpf): bool {
    $cpfLimpo = preg_replace('/\D/', '', $cpf);
    if (strlen($cpfLimpo) !== 11) return false;
    if (preg_match('/^(\d)\1{10}$/', $cpfLimpo)) return false;
    
    $soma = 0;
    for ($i = 0; $i < 9; $i++) {
        $soma += (int)$cpfLimpo[$i] * (10 - $i);
    }
    $primeiroDigito = 11 - ($soma % 11);
    if ($primeiroDigito >= 10) $primeiroDigito = 0;
    if ($primeiroDigito !== (int)$cpfLimpo[9]) return false;
    
    $soma = 0;
    for ($i = 0; $i < 10; $i++) {
        $soma += (int)$cpfLimpo[$i] * (11 - $i);
    }
    $segundoDigito = 11 - ($soma % 11);
    if ($segundoDigito >= 10) $segundoDigito = 0;
    return $segundoDigito === (int)$cpfLimpo[10];
}
