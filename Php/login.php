<?php
session_start();
require_once 'db.php';

// Mapeamento de domínios para tipos de usuário, suas pastas e arquivos iniciais
$dominios_tipo_usuario = [
    '@diretor.com' => ['tipo' => 'diretor', 'Diretor' => 'Diretor', 'arquivo' => 'diretorA.html'],
    '@dir.empresa.com' => ['tipo' => 'diretor', 'Diretor' => 'Diretor', 'arquivo' => 'diretorA.html'],
    
    '@gerente.com' => ['tipo' => 'gerente', 'Gerente' => 'Gerente', 'arquivo' => 'Gerente.html'],
    '@ger.empresa.com' => ['tipo' => 'gerente', 'Gerente' => 'Gerente', 'arquivo' => 'Gerente.html'],
    
    '@secretario.com' => ['tipo' => 'secretario', 'pasta' => 'Secretaria', 'arquivo' => 'Secretaria.html'],
    '@sec.empresa.com' => ['tipo' => 'secretario', 'pasta' => 'Secretaria', 'arquivo' => 'Secretaria.html'],
    
    '@veterinario.com' => ['tipo' => 'veterinario', 'pasta' => 'Veterinaria', 'arquivo' => 'SeterinarioDa.html'],
    '@vet.empresa.com' => ['tipo' => 'veterinario', 'pasta' => 'Veterinaria', 'arquivo' => 'SeterinarioDa.html'],
    
    '@voluntario.com' => ['tipo' => 'voluntario', 'pasta' => 'Voluntario', 'arquivo' => 'voluntario.html'],
    '@vol.empresa.com' => ['tipo' => 'voluntario', 'pasta' => 'Voluntario', 'arquivo' => 'voluntario.html']
];

// Função para determinar o tipo e pasta baseado no email
function determinarTipoPorEmail($email, $dominios_tipo_usuario) {
    foreach ($dominios_tipo_usuario as $dominio => $config) {
        if (stripos($email, $dominio) !== false) {
            return $config;
        }
    }
    // Cliente é o padrão (sem domínio específico)
    return ['tipo' => 'cliente', 'pasta' => 'Cliente', 'arquivo' => 'cliente.html'];
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$erro = '';

// Processamento do login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    
    if (empty($email) || empty($senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } else {
        $stmt = $conn->prepare("SELECT id_usuario, nome, email, senha, tipo_usuario FROM usuario WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $usuario = $result->fetch_assoc();
            
            if (password_verify($senha, $usuario['senha'])) {
                // Detectar tipo, pasta e arquivo baseado no domínio do email
                $config = determinarTipoPorEmail($email, $dominios_tipo_usuario);
                $tipo_detectado = $config['tipo'];
                $pasta_destino = $config['pasta'];
                $arquivo_destino = $config['arquivo'];
                
                // Atualizar tipo no banco se necessário
                if (empty($usuario['tipo_usuario']) || $usuario['tipo_usuario'] !== $tipo_detectado) {
                    $stmt_update = $conn->prepare("UPDATE usuario SET tipo_usuario = ? WHERE id_usuario = ?");
                    $stmt_update->bind_param("si", $tipo_detectado, $usuario['id_usuario']);
                    $stmt_update->execute();
                    $stmt_update->close();
                    $usuario['tipo_usuario'] = $tipo_detectado;
                }
                
                // Definir variáveis de sessão
                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nome'] = $usuario['nome'];
                $_SESSION['email'] = $usuario['email'];
                $_SESSION['tipo_usuario'] = $usuario['tipo_usuario'];
                $_SESSION['tipo'] = $pasta_destino . '/';
                
                // Redirecionar para a pasta e arquivo específico
                header("Location: " . $pasta_destino . "/" . $arquivo_destino);
                exit();
            } else {
                $erro = 'Email ou senha incorretos.';
            }
        } else {
            $erro = 'Email ou senha incorretos.';
        }
        $stmt->close();
    }
}
?>