<?php
/**
 * API Principal do Agente de IA para Economia de Energia e Água
 * Arquivo: api/index.php
 */

// Configurações de CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Responder a requisições OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluir configuração do banco de dados
require_once '../database_config.php';

// Incluir classes da API
require_once 'classes/Usuario.php';
require_once 'classes/ConsumoService.php';
require_once 'classes/DicasService.php';
require_once 'classes/ChatbotService.php';
require_once 'classes/RelatorioService.php';
require_once 'classes/NotificacaoService.php';

// Função para retornar resposta JSON
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Função para retornar erro
function errorResponse($message, $status = 400) {
    jsonResponse(['error' => true, 'message' => $message], $status);
}

// Função para retornar sucesso
function successResponse($data, $message = 'Sucesso') {
    jsonResponse(['error' => false, 'message' => $message, 'data' => $data]);
}

// Obter método HTTP e rota
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/api', '', $path);
$segments = explode('/', trim($path, '/'));

// Obter dados da requisição
$input = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE && !empty(file_get_contents('php://input'))) {
    errorResponse('JSON inválido');
}

// Roteamento da API
try {
    switch ($segments[0]) {
        case 'usuarios':
            handleUsuarios($method, $segments, $input);
            break;
            
        case 'consumo':
            handleConsumo($method, $segments, $input);
            break;
            
        case 'dicas':
            handleDicas($method, $segments, $input);
            break;
            
        case 'chatbot':
            handleChatbot($method, $segments, $input);
            break;
            
        case 'relatorios':
            handleRelatorios($method, $segments, $input);
            break;
            
        case 'notificacoes':
            handleNotificacoes($method, $segments, $input);
            break;
            
        case 'dashboard':
            handleDashboard($method, $segments, $input);
            break;
            
        case '':
        case 'status':
            successResponse(['status' => 'API funcionando', 'version' => '1.0.0']);
            break;
            
        default:
            errorResponse('Endpoint não encontrado', 404);
    }
} catch (Exception $e) {
    errorResponse('Erro interno: ' . $e->getMessage(), 500);
}

// Handlers para cada endpoint

function handleUsuarios($method, $segments, $input) {
    $usuarioService = new Usuario();
    
    switch ($method) {
        case 'GET':
            if (isset($segments[1])) {
                $usuario = $usuarioService->buscarPorId($segments[1]);
                if ($usuario) {
                    successResponse($usuario);
                } else {
                    errorResponse('Usuário não encontrado', 404);
                }
            } else {
                $usuarios = $usuarioService->listarTodos();
                successResponse($usuarios);
            }
            break;
            
        case 'POST':
            if (!$input) {
                errorResponse('Dados não fornecidos');
            }
            $resultado = $usuarioService->criar($input);
            if ($resultado['success']) {
                successResponse($resultado['data'], 'Usuário criado com sucesso');
            } else {
                errorResponse($resultado['message']);
            }
            break;
            
        case 'PUT':
            if (!isset($segments[1]) || !$input) {
                errorResponse('ID do usuário e dados são obrigatórios');
            }
            $resultado = $usuarioService->atualizar($segments[1], $input);
            if ($resultado['success']) {
                successResponse($resultado['data'], 'Usuário atualizado com sucesso');
            } else {
                errorResponse($resultado['message']);
            }
            break;
            
        case 'DELETE':
            if (!isset($segments[1])) {
                errorResponse('ID do usuário é obrigatório');
            }
            $resultado = $usuarioService->deletar($segments[1]);
            if ($resultado['success']) {
                successResponse(null, 'Usuário deletado com sucesso');
            } else {
                errorResponse($resultado['message']);
            }
            break;
            
        default:
            errorResponse('Método não permitido', 405);
    }
}

function handleConsumo($method, $segments, $input) {
    $consumoService = new ConsumoService();
    
    switch ($method) {
        case 'GET':
            if (isset($segments[1])) {
                // GET /consumo/{usuario_id}
                $filtros = $_GET;
                $dados = $consumoService->buscarPorUsuario($segments[1], $filtros);
                successResponse($dados);
            } else {
                errorResponse('ID do usuário é obrigatório');
            }
            break;
            
        case 'POST':
            if (!$input) {
                errorResponse('Dados não fornecidos');
            }
            $resultado = $consumoService->adicionarConsumo($input);
            if ($resultado['success']) {
                successResponse($resultado['data'], 'Consumo adicionado com sucesso');
            } else {
                errorResponse($resultado['message']);
            }
            break;
            
        default:
            errorResponse('Método não permitido', 405);
    }
}

function handleDicas($method, $segments, $input) {
    $dicasService = new DicasService();
    
    switch ($method) {
        case 'GET':
            $filtros = $_GET;
            $dicas = $dicasService->buscarDicas($filtros);
            successResponse($dicas);
            break;
            
        case 'POST':
            if (!$input) {
                errorResponse('Dados não fornecidos');
            }
            $resultado = $dicasService->criarDica($input);
            if ($resultado['success']) {
                successResponse($resultado['data'], 'Dica criada com sucesso');
            } else {
                errorResponse($resultado['message']);
            }
            break;
            
        default:
            errorResponse('Método não permitido', 405);
    }
}

function handleChatbot($method, $segments, $input) {
    $chatbotService = new ChatbotService();
    
    switch ($method) {
        case 'POST':
            if (!$input || !isset($input['pergunta'])) {
                errorResponse('Pergunta é obrigatória');
            }
            $resultado = $chatbotService->processarPergunta($input);
            if ($resultado['success']) {
                successResponse($resultado['data'], 'Resposta gerada com sucesso');
            } else {
                errorResponse($resultado['message']);
            }
            break;
            
        case 'GET':
            // Buscar histórico de conversas
            if (isset($segments[1])) {
                $historico = $chatbotService->buscarHistorico($segments[1]);
                successResponse($historico);
            } else {
                errorResponse('ID do usuário é obrigatório');
            }
            break;
            
        default:
            errorResponse('Método não permitido', 405);
    }
}

function handleRelatorios($method, $segments, $input) {
    $relatorioService = new RelatorioService();
    
    switch ($method) {
        case 'POST':
            if (!$input) {
                errorResponse('Dados não fornecidos');
            }
            $resultado = $relatorioService->gerarRelatorio($input);
            if ($resultado['success']) {
                successResponse($resultado['data'], 'Relatório gerado com sucesso');
            } else {
                errorResponse($resultado['message']);
            }
            break;
            
        case 'GET':
            if (isset($segments[1])) {
                $relatorios = $relatorioService->buscarPorUsuario($segments[1]);
                successResponse($relatorios);
            } else {
                errorResponse('ID do usuário é obrigatório');
            }
            break;
            
        default:
            errorResponse('Método não permitido', 405);
    }
}

function handleNotificacoes($method, $segments, $input) {
    $notificacaoService = new NotificacaoService();
    
    switch ($method) {
        case 'GET':
            if (isset($segments[1])) {
                $notificacoes = $notificacaoService->buscarPorUsuario($segments[1]);
                successResponse($notificacoes);
            } else {
                errorResponse('ID do usuário é obrigatório');
            }
            break;
            
        case 'PUT':
            // Marcar como lida
            if (!isset($segments[1])) {
                errorResponse('ID da notificação é obrigatório');
            }
            $resultado = $notificacaoService->marcarComoLida($segments[1]);
            if ($resultado['success']) {
                successResponse(null, 'Notificação marcada como lida');
            } else {
                errorResponse($resultado['message']);
            }
            break;
            
        default:
            errorResponse('Método não permitido', 405);
    }
}

function handleDashboard($method, $segments, $input) {
    if ($method !== 'GET') {
        errorResponse('Método não permitido', 405);
    }
    
    if (!isset($segments[1])) {
        errorResponse('ID do usuário é obrigatório');
    }
    
    $usuarioId = $segments[1];
    
    // Buscar dados do dashboard
    $consumoService = new ConsumoService();
    $dicasService = new DicasService();
    $notificacaoService = new NotificacaoService();
    
    $dashboard = [
        'consumo_atual' => $consumoService->buscarConsumoAtual($usuarioId),
        'economia_mes' => $consumoService->calcularEconomiaMes($usuarioId),
        'dicas_personalizadas' => $dicasService->buscarDicasPersonalizadas($usuarioId),
        'notificacoes_nao_lidas' => $notificacaoService->contarNaoLidas($usuarioId),
        'metas_progresso' => $consumoService->buscarProgressoMetas($usuarioId)
    ];
    
    successResponse($dashboard);
}
?>