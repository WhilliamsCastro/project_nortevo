<?php
// ====================================================================
// CONEXÃO COM O BANCO DE DADOS (PDO) - NORTEVO
// ====================================================================

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'nortevo');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    // Tenta conectar diretamente ao banco
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Se falhar porque o banco de dados não existe, tentamos criar e importar automaticamente
    // Código de erro comum de DB inexistente: 1049 (SQLSTATE[HY000] [1049])
    if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
        try {
            // Conecta sem especificar o banco de dados
            $dsnNoDb = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
            $pdoNoDb = new PDO($dsnNoDb, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            
            // Cria o banco de dados
            $pdoNoDb->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // Agora reconecta informando o banco
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // Lê o schema.sql
            $schemaFile = __DIR__ . '/../schema.sql';
            if (file_exists($schemaFile)) {
                $sql = file_get_contents($schemaFile);
                
                // Remove comentários SQL de uma linha
                $sqlClean = preg_replace('/--.*/', '', $sql);
                // Divide as instruções por ponto e vírgula
                $queries = array_filter(array_map('trim', explode(';', $sqlClean)));
                
                foreach ($queries as $query) {
                    if (!empty($query)) {
                        $pdo->exec($query);
                    }
                }
            }
        } catch (PDOException $ex) {
            exibirErroConexao($ex);
        }
    } else {
        exibirErroConexao($e);
    }
}

function exibirErroConexao(PDOException $e) {
    // Retorna erro amigável em formato JSON caso seja uma requisição API
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false || ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Erro de conexão com o banco de dados. Certifique-se de que o MySQL no XAMPP está ativo e que as credenciais do db.php estão corretas.'
        ]);
        exit;
    }
    
    // Retorna erro legível em HTML caso contrário
    die("<h3>Erro de Conexão:</h3><p>Não foi possível conectar ou configurar o banco de dados MySQL.</p>
         <p><b>Mensagem:</b> " . htmlspecialchars($e->getMessage()) . "</p>
         <p><i>Verifique se o painel do XAMPP está rodando, se o MySQL foi iniciado e se o banco 'nortevo' foi criado.</i></p>");
}
