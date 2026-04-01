<?php
require_once __DIR__ . '/../../config.php';

use es\ucm\fdi\aw\Pedido\PedidoAppService;

if (!estaLogueado() || !($_SESSION['esCamarero'] ?? false) && !($_SESSION['esAdmin'] ?? false)) {
    header('Location: ' . RUTA_RAIZ . 'inicio.php');
    exit();
}

$service = new PedidoAppService();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pedidoId = (int)($_POST['pedido_id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    $camareroId = $_SESSION['idUsuario'];
    
    switch ($accion) {
        case 'cobrar':
            $service->cobrarPedido($pedidoId, $camareroId);
            break;
        case 'preparar_entrega':
            $service->prepararEntrega($pedidoId, $camareroId);
            break;
        case 'entregar':
            $service->entregarPedido($pedidoId, $camareroId);
            break;
    }
    header('Location: pedidos-pendientes.php');
    exit();
}

// Obtener pedidos relevantes para el camarero
$recibidos = $service->getPedidosPorEstados(['recibido']);
$listosCocina = $service->getPedidosPorEstados(['listo_cocina']);
$terminados = $service->getPedidosPorEstados(['terminado']);

$rutaImgs = RUTA_IMGS;
$avatarCamarero = htmlspecialchars($_SESSION['nombre'] ?? 'Camarero', ENT_QUOTES, 'UTF-8');
$tituloPagina = 'Panel Camarero';

// Función auxiliar para generar tarjetas de pedido
function generarTarjetaPedido($pedido, $accion, $botonTexto, $botonColor) {
    $tipo = $pedido->tipo === 'local' ? '🍽️' : '🥡';
    $total = number_format($pedido->total_con_iva, 2);
    $hora = date('H:i', strtotime($pedido->fecha_creacion));
    $nombreClienteSanitizado = htmlspecialchars($pedido->nombre_cliente, ENT_QUOTES, 'UTF-8');
    
    // Líneas del pedido
    $lineasHtml = '';
    foreach ($pedido->lineas as $l) {
        $nombreProductoSanitizado = htmlspecialchars($l->nombre_producto, ENT_QUOTES, 'UTF-8');
        $lineasHtml .= "<div>{$l->cantidad}x {$nombreProductoSanitizado}</div>";
    }
    
    return <<<HTML
    <div class="tarjeta-pedido">
        <div class="header-pedido">
            <strong class="pedido-numero">#{$pedido->numero_pedido}</strong>
            <span class="pedido-tipo">{$tipo} {$hora}</span>
        </div>
        <div class="pedido-cliente">Cliente: {$nombreClienteSanitizado}</div>
        <div class="pedido-lineas">{$lineasHtml}</div>
        <div class="pedido-footer">
            <strong>{$total} €</strong>
            <form method="POST" class="pedido-accion">
                <input type="hidden" name="pedido_id" value="{$pedido->id}">
                <input type="hidden" name="accion" value="{$accion}">
                <button type="submit" class="boton-accion" style="background:{$botonColor};">{$botonTexto}</button>
            </form>
        </div>
    </div>
HTML;
}

// Generar HTML para cada sección
$recibidosHtml = '';
foreach ($recibidos as $p) {
    $recibidosHtml .= generarTarjetaPedido($p, 'cobrar', '💰 Cobrar', '#f39c12');
}

$listosHtml = '';
foreach ($listosCocina as $p) {
    $listosHtml .= generarTarjetaPedido($p, 'preparar_entrega', '📦 Preparar', '#3498db');
}

$terminadosHtml = '';
foreach ($terminados as $p) {
    $terminadosHtml .= generarTarjetaPedido($p, 'entregar', '✅ Entregar', '#2ecc71');
}

$numRecibidos = count($recibidos);
$numListos = count($listosCocina);
$numTerminados = count($terminados);

$contenidoPrincipal = <<<HTML
<div class="panel-camarero-header">
    <h1>Panel Camarero</h1>
    <div class="usuario-resumen">
        <span class="icono-usuario">👤</span>
        <strong>{$avatarCamarero}</strong>
    </div>
</div>

<h2 class="titulo-seccion recepcion">💰 Pendientes de Cobro ({$numRecibidos})</h2>
<div class="seccion-pedidos">{$recibidosHtml}</div>

<h2 class="titulo-seccion cocina">📦 Listos desde Cocina ({$numListos})</h2>
<div class="seccion-pedidos">{$listosHtml}</div>

<h2 class="titulo-seccion terminados">✅ Listos para Entregar ({$numTerminados})</h2>
<div class="seccion-pedidos">{$terminadosHtml}</div>
HTML;

if (empty($recibidosHtml) && empty($listosHtml) && empty($terminadosHtml)) {
    $contenidoPrincipal .= '<p style="text-align:center;color:#888;font-size:1.2em;margin-top:30px;">No hay pedidos pendientes 🎉</p>';
}

require RAIZ_APP . '/includes/vistas/comun/plantilla.php';
