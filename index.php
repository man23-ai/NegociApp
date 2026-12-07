<?php
declare(strict_types=1);

require_once 'Inicio.php';

verificarSesion();

$pdo = conectarBD();

$modules = [
    'inventarios' => [
        'title' => 'Inventarios', 'icon' => '▦', 'description' => 'Control de existencias y movimientos',
        'fields' => [
            'codigo' => ['Código del producto', 'text', true],
            'descripcion' => ['Descripción', 'text', true],
            'movimiento' => ['Tipo de movimiento', 'select:Entrada|Salida', true],
            'cantidad' => ['Cantidad', 'number', true],
            'precio' => ['Precio unitario', 'number', false],
            'fecha' => ['Fecha', 'date', true],
        ]
    ],
    'abastecimiento' => [
        'title' => 'Abastecimiento', 'icon' => '▣', 'description' => 'Proveedores y órdenes de compra',
        'fields' => [
            'proveedor' => ['Proveedor', 'text', true],
            'producto' => ['Producto solicitado', 'text', true],
            'tiempo_entrega' => ['Tiempo de entrega (días)', 'number', true],
            'punto_reorden' => ['Punto de reorden', 'number', false],
            'stock_seguridad' => ['Stock de seguridad', 'number', false],
            'cantidad' => ['Cantidad solicitada', 'number', true],
            'estado' => ['Estado de la orden', 'select:Pendiente|Solicitada|Recibida|Cancelada', true],
            'fecha' => ['Fecha de orden', 'date', true],
        ]
    ],
    'ventas' => [
        'title' => 'Ventas y pedidos', 'icon' => '🛒', 'description' => 'Clientes, ventas y seguimiento de pedidos',
        'fields' => [
            'cliente' => ['Cliente', 'text', true],
            'producto' => ['Producto', 'text', true],
            'codigo' => ['Código del producto', 'text', false],
            'cantidad' => ['Cantidad', 'number', true],
            'precio' => ['Precio unitario', 'number', true],
            'estado' => ['Estado del pedido', 'select:Recibido|Preparando|Enviado|Entregado|Cancelado', true],
            'fecha' => ['Fecha de venta', 'date', true],
        ]
    ],
    'distribucion' => [
        'title' => 'Distribución y entregas', 'icon' => '🚚', 'description' => 'Domicilios, zonas y seguimiento de entregas',
        'fields' => [
            'cliente' => ['Cliente', 'text', true],
            'domicilio' => ['Domicilio de entrega', 'text', true],
            'zona' => ['Zona', 'text', true],
            'pedido' => ['Número o descripción del pedido', 'text', true],
            'seguimiento' => ['Código de seguimiento', 'text', false],
            'estado' => ['Resultado de entrega', 'select:En ruta|Entregada|Rechazada|Reprogramada', true],
            'costo' => ['Costo de distribución', 'number', false],
            'fecha' => ['Fecha de entrega', 'date', true],
        ]
    ],
    'promociones' => [
        'title' => 'Promoción digital', 'icon' => '📣', 'description' => 'Catálogo digital y promociones del comercio',
        'fields' => [
            'producto' => ['Nombre del producto', 'text', true],
            'descripcion' => ['Descripción', 'text', true],
            'precio' => ['Precio', 'number', true],
            'foto' => ['URL de fotografía (opcional)', 'url', false],
            'promocion' => ['Promoción o descuento', 'text', false],
            'informacion' => ['Información del comercio', 'text', false],
            'estado' => ['Visibilidad', 'select:Publicado|Oculto', true],
        ]
    ],
];

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function getRecords(PDO $pdo, string $module): array {
    $stmt = $pdo->prepare('SELECT id, data, created_at FROM registros WHERE modulo = ? ORDER BY id DESC');
    $stmt->execute([$module]);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $data = json_decode($row['data'], true) ?: [];
        $rows[] = ['id' => (int)$row['id'], 'data' => $data, 'created_at' => $row['created_at']];
    }
    return $rows;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $module = $_POST['module'] ?? '';
    if (!isset($modules[$module])) {
        header('Location: index.php'); exit;
    }

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $data = [];
        foreach ($modules[$module]['fields'] as $key => $field) {
            $data[$key] = trim((string)($_POST[$key] ?? ''));
        }
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE registros SET data = ? WHERE id = ? AND modulo = ?');
            $stmt->execute([$json, $id, $module]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO registros (modulo, data) VALUES (?, ?)');
            $stmt->execute([$module, $json]);
        }
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM registros WHERE id = ? AND modulo = ?');
        $stmt->execute([(int)($_POST['id'] ?? 0), $module]);
    }
    header('Location: index.php?mod=' . urlencode($module)); exit;
}

$active = $_GET['mod'] ?? 'inicio';
if (!isset($modules[$active]) && $active !== 'inicio' && $active !== 'reportes') $active = 'inicio';

$all = [];
foreach (array_keys($modules) as $key) $all[$key] = getRecords($pdo, $key);
$totalRecords = array_sum(array_map('count', $all));
$totalSales = 0.0;
$delivered = 0;
$outOfStock = [];
$bestProducts = [];
$periodSales = [];
foreach ($all['ventas'] as $r) {
    $d = $r['data'];
    $totalSales += (float)($d['cantidad'] ?? 0) * (float)($d['precio'] ?? 0);
    $product = $d['producto'] ?? 'Sin nombre';
    $bestProducts[$product] = ($bestProducts[$product] ?? 0) + (int)($d['cantidad'] ?? 0);
    $month = substr((string)($d['fecha'] ?? ''), 0, 7);
    if ($month !== '') $periodSales[$month] = ($periodSales[$month] ?? 0) + (float)($d['cantidad'] ?? 0) * (float)($d['precio'] ?? 0);
}
foreach ($all['distribucion'] as $r) if (($r['data']['estado'] ?? '') === 'Entregada') $delivered++;

$stock = [];
foreach ($all['inventarios'] as $r) {
    $d = $r['data'];
    $code = trim((string)($d['codigo'] ?? ''));
    if ($code === '') continue;
    $stock[$code] = ($stock[$code] ?? 0) + ((($d['movimiento'] ?? '') === 'Entrada') ? 1 : -1) * (int)($d['cantidad'] ?? 0);
}
foreach ($stock as $code => $qty) if ($qty <= 0) $outOfStock[] = $code;
arsort($bestProducts);
$topProducts = array_slice($bestProducts, 0, 5, true);
$editing = null;
if (isset($_GET['edit'], $modules[$active])) {
    foreach ($all[$active] as $row) if ($row['id'] === (int)$_GET['edit']) $editing = $row;
}
$today = date('Y-m-d');
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NegociApp</title>
<style>
:root{--ink:#172033;--muted:#738096;--line:#e8edf4;--bg:#f4f7fb;--blue:#3867f4;--blue2:#244bd0;--cyan:#eaf1ff;--green:#0f9f76;--red:#df5264;--shadow:0 12px 35px rgba(25,45,85,.07)}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Inter,Segoe UI,Arial,sans-serif;color:var(--ink)}a{text-decoration:none;color:inherit}
.layout{display:flex;min-height:100vh}.sidebar{width:255px;background:#fff;border-right:1px solid var(--line);padding:26px 17px;position:fixed;inset:0 auto 0 0;overflow:auto;z-index:4}
.brand{display:flex;align-items:center;gap:12px;padding:4px 10px 30px}.brand-icon{width:43px;height:43px;border-radius:14px;background:linear-gradient(135deg,#3867f4,#6b8cff);display:grid;place-items:center;color:white;font-size:23px;box-shadow:0 8px 18px #3867f444}.brand strong{display:block;font-size:15px}.brand small{color:var(--muted);font-size:11px}
.nav-label{font-size:10px;letter-spacing:1.4px;color:#a0aabc;font-weight:800;padding:14px 12px 9px}.nav a{display:flex;align-items:center;gap:12px;padding:12px;border-radius:11px;color:#68758b;font-weight:650;font-size:13px;margin:3px 0;transition:.2s}.nav a:hover,.nav a.active{background:#edf2ff;color:var(--blue)}.nav .ico{width:22px;text-align:center;font-size:17px}
.main{margin-left:255px;width:calc(100% - 255px);padding:28px 34px 50px}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:28px}.eyebrow{color:var(--muted);font-size:12px;margin-bottom:5px}.topbar h1{font-size:25px;margin:0}.profile{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--line);padding:8px 13px;border-radius:30px;font-size:12px;font-weight:700}.avatar{width:30px;height:30px;border-radius:50%;background:#e7edff;color:var(--blue);display:grid;place-items:center}
.hero{background:linear-gradient(115deg,#244bd0,#527cff);border-radius:20px;padding:28px 30px;color:white;display:flex;justify-content:space-between;align-items:center;box-shadow:0 15px 30px #3867f426;margin-bottom:23px;overflow:hidden}.hero h2{font-size:22px;margin:0 0 8px}.hero p{margin:0;color:#e4eaff;font-size:13px}.hero-mark{font-size:70px;opacity:.22;padding-right:20px}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;margin:18px 0 24px}.stat,.panel,.module-card{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow)}.stat{padding:18px}.stat-head{display:flex;justify-content:space-between;color:var(--muted);font-size:12px}.stat-icon{width:34px;height:34px;border-radius:11px;background:var(--cyan);display:grid;place-items:center;color:var(--blue);font-size:17px}.stat strong{display:block;font-size:25px;margin:14px 0 4px}.stat small{color:var(--muted);font-size:11px}
.section-head{display:flex;align-items:center;justify-content:space-between;margin:27px 0 14px}.section-head h2{font-size:17px;margin:0}.section-head p{font-size:12px;color:var(--muted);margin:5px 0 0}
.module-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px}.module-card{padding:20px;min-height:145px;transition:.2s;display:block}.module-card:hover{transform:translateY(-3px);border-color:#cbd7ff;box-shadow:0 15px 35px #244bd018}.module-icon{width:43px;height:43px;border-radius:13px;background:#edf2ff;color:var(--blue);display:grid;place-items:center;font-size:21px;margin-bottom:16px}.module-card h3{margin:0 0 6px;font-size:15px}.module-card p{margin:0;color:var(--muted);font-size:11px;line-height:1.5}
.panel{padding:21px;margin-top:18px}.panel h3{font-size:15px;margin:0 0 16px}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:620px}th{text-align:left;color:#8994a7;font-size:10px;text-transform:uppercase;letter-spacing:.6px;padding:12px;border-bottom:1px solid var(--line)}td{font-size:12px;padding:13px 12px;border-bottom:1px solid #f0f2f7;color:#465269}tr:last-child td{border-bottom:0}.pill{display:inline-block;padding:5px 9px;border-radius:30px;background:#edf2ff;color:#3867f4;font-size:10px;font-weight:750}.pill.ok{background:#e6f8f1;color:#0b916a}.pill.bad{background:#fff0f1;color:#d54a5a}
.btn{border:0;border-radius:10px;background:var(--blue);color:white;padding:10px 15px;font-weight:700;font-size:12px;cursor:pointer;display:inline-flex;align-items:center;gap:7px}.btn:hover{background:var(--blue2)}.btn.light{background:#edf2ff;color:var(--blue)}.btn.danger{background:#fff0f1;color:#d54a5a}.btn.small{padding:7px 10px;font-size:11px}
.toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:18px 0}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.field label{display:block;font-size:11px;font-weight:750;color:#59657a;margin-bottom:7px}.field input,.field select{width:100%;border:1px solid #dfe5ef;border-radius:10px;padding:11px 12px;font-size:12px;color:var(--ink);background:#fff;outline:none}.field input:focus,.field select:focus{border-color:var(--blue);box-shadow:0 0 0 3px #3867f418}.form-actions{display:flex;gap:9px;margin-top:17px}.empty{text-align:center;padding:35px;color:var(--muted);font-size:13px}.empty b{display:block;color:var(--ink);margin-bottom:5px}
.report-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.bar-row{margin:13px 0}.bar-label{display:flex;justify-content:space-between;font-size:11px;margin-bottom:7px}.bar{height:8px;background:#edf1f7;border-radius:10px;overflow:hidden}.bar span{display:block;height:100%;background:linear-gradient(90deg,#3867f4,#78a0ff);border-radius:10px}
.mobile-menu{display:none}.footer{color:#a0aabc;font-size:10px;text-align:center;margin-top:35px}
@media(max-width:1000px){.stats{grid-template-columns:repeat(2,1fr)}.module-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:700px){.sidebar{transform:translateX(-100%);transition:.25s}.sidebar.open{transform:translateX(0)}.main{margin:0;width:100%;padding:20px 15px 35px}.mobile-menu{display:inline-flex}.topbar{align-items:flex-start}.topbar h1{font-size:20px}.profile{display:none}.hero{padding:22px}.hero-mark{font-size:45px;padding:0}.stats{gap:9px}.stat{padding:13px}.stat strong{font-size:21px}.module-grid{grid-template-columns:1fr 1fr;gap:10px}.module-card{padding:15px;min-height:135px}.module-card h3{font-size:13px}.report-grid{grid-template-columns:1fr}.form-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="layout">
<aside class="sidebar" id="sidebar">
    <div class="brand"><div class="brand-icon">⌂</div><div><strong>NegociApp</strong><small>PLATAFORMA DIGITAL</small></div></div>
    <div class="nav-label">MENÚ PRINCIPAL</div>
    <nav class="nav">
        <a class="<?= $active==='inicio'?'active':'' ?>" href="index.php"><span class="ico">⌂</span> Panel principal</a>
        <?php foreach ($modules as $key=>$m): ?>
            <a class="<?= $active===$key?'active':'' ?>" href="index.php?mod=<?= h($key) ?>"><span class="ico"><?= h($m['icon']) ?></span><?= h($m['title']) ?></a>
        <?php endforeach; ?>
        <a class="<?= $active==='reportes'?'active':'' ?>" href="index.php?mod=reportes"><span class="ico">▥</span> Reportes e indicadores</a>
    </nav>
    <div class="nav-label" style="margin-top:22px">SISTEMA</div>
    <div style="padding:10px 12px;color:#8994a7;font-size:11px;line-height:1.7">Administración del comercio<br>Control de operaciones y ventas</div>
</aside>

<main class="main">
<header class="topbar">
    <div>
        <button class="btn light mobile-menu" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
        <div class="eyebrow">NegociApp Digital / <?= $active==='inicio'?'Inicio':h($active==='reportes'?'Reportes':$modules[$active]['title']) ?></div>
        <h1><?= $active==='inicio'?'Panel de control':($active==='reportes'?'Reportes e indicadores':h($modules[$active]['title'])) ?></h1>
    </div>

    <div class="profile">

    <span class="avatar">CL</span>

    <?= htmlspecialchars($_SESSION['nombre']) ?>

    <form action="logout.php" method="POST">
        <button type="submit" class="btn danger small">
            Cerrar sesión
        </button>
    </form>

</div>
</header>

<?php if ($active === 'inicio'): ?>
<section class="hero"><div><h2>¡Bienvenido a tu NegociApp!</h2><p>Administra tus productos, pedidos, entregas y promociones desde un solo lugar.</p></div><div class="hero-mark">⌂</div></section>
<section class="stats">
    <div class="stat"><div class="stat-head">Registros totales <span class="stat-icon">▤</span></div><strong><?= $totalRecords ?></strong><small>Información guardada en el sistema</small></div>
    <div class="stat"><div class="stat-head">Ventas acumuladas <span class="stat-icon">↗</span></div><strong>$<?= number_format($totalSales,2) ?></strong><small>Calculadas a partir de ventas registradas</small></div>
    <div class="stat"><div class="stat-head">Entregas completadas <span class="stat-icon">✓</span></div><strong><?= $delivered ?></strong><small>Pedidos marcados como entregados</small></div>
    <div class="stat"><div class="stat-head">Productos agotados <span class="stat-icon">!</span></div><strong><?= count($outOfStock) ?></strong><small>Según movimientos de inventario</small></div>
</section>
<div class="section-head"><div><h2>Áreas de trabajo</h2><p>Selecciona un módulo para administrar el negocio</p></div></div>
<section class="module-grid">
<?php foreach ($modules as $key=>$m): ?>
<a class="module-card" href="index.php?mod=<?= h($key) ?>"><div class="module-icon"><?= h($m['icon']) ?></div><h3><?= h($m['title']) ?></h3><p><?= h($m['description']) ?></p></a>
<?php endforeach; ?>
<a class="module-card" href="index.php?mod=reportes"><div class="module-icon">▥</div><h3>Reportes e indicadores</h3><p>Consulta resultados y métricas del comercio.</p></a>
</section>
<div class="footer">NegociApp · Panel de administración</div>

<?php elseif ($active === 'reportes'): ?>
<div class="stats">
    <div class="stat"><div class="stat-head">Ventas totales <span class="stat-icon">↗</span></div><strong>$<?= number_format($totalSales,2) ?></strong><small>Suma de cantidad × precio</small></div>
    <div class="stat"><div class="stat-head">Pedidos entregados <span class="stat-icon">✓</span></div><strong><?= $delivered ?></strong><small>Entregas completadas</small></div>
    <div class="stat"><div class="stat-head">Productos sin existencia <span class="stat-icon">!</span></div><strong><?= count($outOfStock) ?></strong><small>Códigos con stock menor o igual a cero</small></div>
    <div class="stat"><div class="stat-head">Órdenes de compra <span class="stat-icon">▣</span></div><strong><?= count($all['abastecimiento']) ?></strong><small>Registradas en abastecimiento</small></div>
</div>
<div class="report-grid">
<div class="panel"><h3>Productos más vendidos</h3>
<?php if (!$topProducts): ?><div class="empty">Aún no hay ventas registradas.</div><?php else: $max = max($topProducts); foreach ($topProducts as $name=>$qty): ?>
<div class="bar-row"><div class="bar-label"><b><?= h($name) ?></b><span><?= $qty ?> unidades</span></div><div class="bar"><span style="width:<?= max(3,($qty/$max)*100) ?>%"></span></div></div>
<?php endforeach; endif; ?></div>
<div class="panel"><h3>Ventas por periodo (mes)</h3>
<?php if (!$periodSales): ?><div class="empty">Agrega ventas con fecha para generar este reporte.</div><?php else: ksort($periodSales); foreach ($periodSales as $month=>$amount): ?>
<div class="bar-row"><div class="bar-label"><b><?= h($month) ?></b><span>$<?= number_format($amount,2) ?></span></div><div class="bar"><span style="width:<?= max(3,($amount/max($periodSales))*100) ?>%"></span></div></div>
<?php endforeach; endif; ?></div>
<div class="panel"><h3>Productos agotados</h3>
<?php if (!$outOfStock): ?><div class="empty">No hay productos agotados detectados.</div><?php else: ?><p style="font-size:12px;color:#68758b">Códigos sin existencia disponible:</p><?php foreach ($outOfStock as $code): ?><span class="pill bad" style="margin:4px"><?= h($code) ?></span><?php endforeach; endif; ?></div>
<div class="panel"><h3>Entregas por estado</h3>
<?php $states=[]; foreach($all['distribucion'] as $r){$s=$r['data']['estado']??'Sin estado';$states[$s]=($states[$s]??0)+1;} ?>
<?php if (!$states): ?><div class="empty">No hay entregas registradas.</div><?php else: foreach($states as $s=>$n): ?><div class="bar-row"><div class="bar-label"><b><?= h($s) ?></b><span><?= $n ?></span></div><div class="bar"><span style="width:<?= ($n/max($states))*100 ?>%"></span></div></div><?php endforeach; endif; ?>
<p style="font-size:10px;color:#9aa4b5">El sistema registra el estado de entrega; para medir entregas a tiempo, captura fechas planeadas y reales en tu operación.</p></div>
</div>

<?php else: $m=$modules[$active]; $rows=$all[$active]; ?>
<div class="toolbar"><div><span style="color:#78859a;font-size:12px"><?= h($m['description']) ?></span></div><a class="btn" href="index.php?mod=<?= h($active) ?>#form">＋ Nuevo registro</a></div>
<?php if ($editing): ?><div class="panel" id="form"><h3>Editar registro #<?= $editing['id'] ?></h3><?php else: ?><div class="panel" id="form"><h3>Agregar registro</h3><?php endif; ?>
<form method="post" action="index.php?mod=<?= h($active) ?>">
<input type="hidden" name="action" value="save"><input type="hidden" name="module" value="<?= h($active) ?>"><input type="hidden" name="id" value="<?= (int)($editing['id']??0) ?>">
<div class="form-grid">
<?php foreach($m['fields'] as $key=>$field): $value=$editing['data'][$key]??($key==='fecha'?$today:''); $type=$field[1]; ?>
<div class="field"><label for="<?= h($key) ?>"><?= h($field[0]) ?><?= $field[2]?' *':'' ?></label>
<?php if(str_starts_with($type,'select:')): $opts=explode('|',substr($type,7)); ?>
<select id="<?= h($key) ?>" name="<?= h($key) ?>" <?= $field[2]?'required':'' ?>><option value="">Selecciona...</option><?php foreach($opts as $opt): ?><option value="<?= h($opt) ?>" <?= $value===$opt?'selected':'' ?>><?= h($opt) ?></option><?php endforeach; ?></select>
<?php else: ?><input id="<?= h($key) ?>" name="<?= h($key) ?>" type="<?= h($type) ?>" value="<?= h($value) ?>" <?= $field[2]?'required':'' ?> <?= $type==='number'?'min="0" step="0.01"':'' ?>><?php endif; ?>
</div>
<?php endforeach; ?>
</div><div class="form-actions"><button class="btn" type="submit"><?= $editing?'Guardar cambios':'Guardar registro' ?></button><?php if($editing): ?><a class="btn light" href="index.php?mod=<?= h($active) ?>">Cancelar</a><?php endif; ?></div>
</form></div>

<div class="panel"><div class="section-head" style="margin:0 0 12px"><div><h2>Registros guardados</h2><p><?= count($rows) ?> registro(s) en este módulo</p></div></div>
<?php if(!$rows): ?><div class="empty"><b>No hay registros todavía</b>Utiliza el formulario para agregar el primero.</div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>ID</th><?php foreach($m['fields'] as $f): ?><th><?= h($f[0]) ?></th><?php endforeach; ?><th>Acciones</th></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr><td>#<?= $row['id'] ?></td><?php foreach($m['fields'] as $key=>$f): $val=$row['data'][$key]??''; ?><td><?php if($key==='estado'||$key==='movimiento'): ?><span class="pill <?= in_array($val,['Entregada','Recibida','Publicado','Entrada'])?'ok':(in_array($val,['Rechazada','Cancelada','Oculto','Salida'])?'bad':'') ?>"><?= h($val) ?></span><?php elseif($key==='precio'||$key==='costo'): ?>$<?= number_format((float)$val,2) ?><?php else: ?><?= h($val) ?><?php endif; ?></td><?php endforeach; ?>
<td style="white-space:nowrap"><a class="btn light small" href="index.php?mod=<?= h($active) ?>&edit=<?= $row['id'] ?>#form">Editar</a>
<form method="post" style="display:inline" onsubmit="return confirm('¿Seguro que deseas eliminar este registro?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="module" value="<?= h($active) ?>"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn danger small" type="submit">Eliminar</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</div>
<?php endif; ?>
<div class="footer">NegociApp · Los datos se guardan en tu base de datos MySQL local.</div>
</main></div>
</body></html>
