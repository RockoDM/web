<?php
// admin.php - Versión Multi-Pantalla
$db_file = 'clientes_db.json';
$mensaje = "";
$tipo_msg = ""; 

if (!file_exists($db_file)) file_put_contents($db_file, json_encode([]));
$clientes = json_decode(file_get_contents($db_file), true);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ELIMINAR
    if (isset($_POST['accion']) && $_POST['accion'] == 'borrar') {
        $cod = $_POST['codigo_oculto'];
        if (isset($clientes[$cod])) {
            unset($clientes[$cod]);
            file_put_contents($db_file, json_encode($clientes));
            $mensaje = "Cliente eliminado."; $tipo_msg = "error"; 
        }
    }
    
    // DESVINCULAR (RESETEAR DISPOSITIVOS)
    elseif (isset($_POST['accion']) && $_POST['accion'] == 'desvincular') {
        $cod = $_POST['codigo_oculto'];
        if (isset($clientes[$cod])) {
            $clientes[$cod]['devices'] = []; // Vaciamos la lista
            // Borramos campo viejo por si acaso
            if(isset($clientes[$cod]['device'])) unset($clientes[$cod]['device']); 
            
            file_put_contents($db_file, json_encode($clientes));
            $mensaje = "Dispositivos liberados para <b>$cod</b>."; $tipo_msg = "success"; 
        }
    }

    // GUARDAR
    elseif (isset($_POST['accion']) && $_POST['accion'] == 'guardar') {
        $codigo = strtoupper(trim($_POST['codigo']));
        $tipo = $_POST['tipo'];
        $pantallas = (int)$_POST['pantallas']; // Nuevo campo
        $existe = isset($clientes[$codigo]);

        // Recuperar lista de devices si ya existe, si no, array vacío
        $devices_actuales = ($existe && isset($clientes[$codigo]['devices'])) ? $clientes[$codigo]['devices'] : [];

        $nuevo_cliente = [
            "vence" => ($tipo == 'fecha') ? $_POST['fecha_fin'] . " 23:59:59" : "",
            "horas" => ($tipo == 'horas') ? (float)$_POST['horas_cantidad'] : 0,
            "limite" => $pantallas, // Guardamos el límite
            "devices" => $devices_actuales
        ];
        
        // Si ya existía y tenía fecha de vencimiento activa en modo horas, la respetamos
        if ($existe && $tipo == 'horas' && $clientes[$codigo]['vence'] != "") {
             $nuevo_cliente['vence'] = $clientes[$codigo]['vence'];
        }

        $clientes[$codigo] = $nuevo_cliente;
        file_put_contents($db_file, json_encode($clientes));
        $mensaje = "Cliente guardado (Max $pantallas pantallas)."; $tipo_msg = "success";
    }
}
$clientes = json_decode(file_get_contents($db_file), true);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Roku Multi-Pantalla</title>
    <style>
        body { font-family: sans-serif; padding: 20px; background: #eef2f5; }
        .container { max-width: 1100px; margin: 0 auto; display: flex; gap: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        input, select, button { width: 100%; padding: 10px; margin: 5px 0; box-sizing: border-box; }
        .msg { padding: 10px; margin-bottom: 15px; text-align: center; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; } .error { background: #f8d7da; color: #721c24; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { padding: 8px; border-bottom: 1px solid #ddd; text-align: left; }
    </style>
</head>
<body>
<div class="msg <?php echo $tipo_msg; ?>" style="display: <?php echo $mensaje == '' ? 'none' : 'block'; ?>"><?php echo $mensaje; ?></div>

<div class="container">
    <div class="card" style="flex:1">
        <h2>Gestionar Cliente</h2>
        <form method="POST">
            <input type="hidden" name="accion" value="guardar">
            <label>Código:</label>
            <input type="text" name="codigo" required style="text-transform:uppercase;">
            
            <label>Pantallas permitidas:</label>
            <select name="pantallas">
                <option value="1">1 Pantalla</option>
                <option value="2">2 Pantallas</option>
                <option value="3">3 Pantallas</option>
                <option value="5">5 Pantallas</option>
            </select>

            <label>Plan:</label>
            <select name="tipo" onchange="document.getElementById('div_h').style.display=(this.value=='horas')?'block':'none';document.getElementById('div_f').style.display=(this.value=='fecha')?'block':'none';">
                <option value="horas">⏳ Por Tiempo</option>
                <option value="fecha">📅 Fecha Fija</option>
            </select>
            <div id="div_h"><label>Horas:</label><input type="number" step="0.01" name="horas_cantidad" value="2"></div>
            <div id="div_f" style="display:none;"><label>Vence:</label><input type="date" name="fecha_fin"></div>
            <button type="submit" style="background:#007bff; color:white; border:none;">Guardar</button>
        </form>
    </div>

    <div class="card" style="flex:2">
        <h3>Clientes Activos</h3>
        <table>
            <tr><th>Código</th><th>Vence</th><th>Pantallas</th><th>Acción</th></tr>
            <?php foreach($clientes as $k => $v): ?>
            <tr>
                <td><b><?php echo $k; ?></b></td>
                <td><?php echo ($v['vence']!="") ? substr($v['vence'],0,16) : $v['horas']."h (Pend)"; ?></td>
                <td>
                    <?php 
                        $usadas = isset($v['devices']) ? count($v['devices']) : 0;
                        $max = isset($v['limite']) ? $v['limite'] : 1;
                        echo "$usadas / $max";
                    ?>
                </td>
                <td>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('¿Resetear dispositivos?');">
                        <input type="hidden" name="accion" value="desvincular"><input type="hidden" name="codigo_oculto" value="<?php echo $k; ?>">
                        <button type="submit" style="cursor:pointer;">🔓 Reset</button>
                    </form>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('¿Borrar?');">
                        <input type="hidden" name="accion" value="borrar"><input type="hidden" name="codigo_oculto" value="<?php echo $k; ?>">
                        <button type="submit" style="color:red; cursor:pointer;">X</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
</body>
</html>