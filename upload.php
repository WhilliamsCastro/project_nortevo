<?php
// ====================================================================
// ENDPOINT DE UPLOAD SEGURO DE ARQUIVOS - NORTEVO
// ====================================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

// Verifica se o usuário está logado
try {
    $user = verificarAcesso($pdo);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Não autorizado.']);
    exit;
}

// Garante que o diretório de uploads existe
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$extensoesPermitidas = ['pdf', 'jpg', 'jpeg', 'png', 'gif'];
$limiteTamanho = 5 * 1024 * 1024; // 5MB

// 1. SUPORTE A UPLOAD MULTIPART/FORM-DATA (Padrão moderno)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['arquivo'])) {
    $file = $_FILES['arquivo'];
    $registro_id = (int)($_POST['registro_id'] ?? 0);
    $entidade = sanitizarValor($_POST['entidade'] ?? 'geral');
    $observacoes = sanitizarValor($_POST['observacoes'] ?? '');
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Erro no upload do arquivo. Código: ' . $file['error']]);
        exit;
    }
    
    if ($file['size'] > $limiteTamanho) {
        echo json_encode(['success' => false, 'message' => 'O arquivo é muito grande. O limite máximo é de 5MB.']);
        exit;
    }
    
    $origName = $file['name'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    
    if (!in_array($ext, $extensoesPermitidas)) {
        echo json_encode(['success' => false, 'message' => 'Formato não permitido. Formatos aceitos: ' . implode(', ', $extensoesPermitidas)]);
        exit;
    }
    
    // Nome do arquivo com hash seguro para evitar colisões e nomes maliciosos
    $secureName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $uploadDir . $secureName;
    
    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        $url = 'uploads/' . $secureName;
        
        try {
            // Registra na tabela documentos
            $stmt = $pdo->prepare("INSERT INTO documentos (registro_id, entidade, nome_arquivo, url, observacoes, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$registro_id, $entidade, $origName, $url, $observacoes, $user['id']]);
            
            registrarLog($pdo, 'UPLOAD', "Arquivo '$origName' enviado para a entidade '$entidade' ID '$registro_id'");
            
            echo json_encode([
                'success' => true,
                'message' => 'Arquivo enviado com sucesso!',
                'url' => $url,
                'nome' => $origName
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Erro ao salvar registro de documento no banco: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Não foi possível mover o arquivo para o diretório de destino.']);
    }
    exit;
}

// 2. SUPORTE A UPLOAD EM BASE64 (Compatibilidade legada com a requisição do front GAS original)
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($data['base64Data'])) {
    $base64Data = $data['base64Data'];
    $nomeArquivo = sanitizarValor($data['nomeArquivo'] ?? 'arquivo.pdf');
    $registro_id = (int)($data['idRegistro'] ?? 0);
    $entidade = sanitizarValor($data['aba'] ?? 'geral');
    $observacoes = sanitizarValor($data['observacoes'] ?? '');
    
    // Decodifica dados do Base64
    $fileData = base64_decode($base64Data, true);
    if ($fileData === false) {
        echo json_encode(['success' => false, 'message' => 'Dados base64 inválidos.']);
        exit;
    }
    
    if (strlen($fileData) > $limiteTamanho) {
        echo json_encode(['success' => false, 'message' => 'O arquivo é muito grande. O limite máximo é de 5MB.']);
        exit;
    }
    
    $ext = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));
    if (!in_array($ext, $extensoesPermitidas)) {
        echo json_encode(['success' => false, 'message' => 'Formato não permitido. Formatos aceitos: ' . implode(', ', $extensoesPermitidas)]);
        exit;
    }
    
    $secureName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $uploadDir . $secureName;
    
    if (file_put_contents($destPath, $fileData) !== false) {
        $url = 'uploads/' . $secureName;
        
        try {
            $stmt = $pdo->prepare("INSERT INTO documentos (registro_id, entidade, nome_arquivo, url, observacoes, usuario_criacao_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$registro_id, $entidade, $nomeArquivo, $url, $observacoes, $user['id']]);
            
            registrarLog($pdo, 'UPLOAD', "Arquivo '$nomeArquivo' (Base64) enviado para a aba '$entidade' ID '$registro_id'");
            
            echo json_encode([
                'success' => true,
                'message' => 'Arquivo enviado com sucesso!',
                'url' => $url,
                'nome' => $nomeArquivo
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Erro ao salvar registro de documento no banco: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Não foi possível gravar o arquivo físico em disco.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Nenhum arquivo ou dado válido recebido.']);
