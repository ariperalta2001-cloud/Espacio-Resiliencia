<?php
session_start();
$db = new PDO('sqlite:resiliencia_total.db');
$db->exec("CREATE TABLE IF NOT EXISTS historias (id INTEGER PRIMARY KEY, nombre TEXT, mensaje TEXT, avatar TEXT, fecha TEXT, likes INTEGER DEFAULT 0)");
$db->exec("CREATE TABLE IF NOT EXISTS respuestas (id INTEGER PRIMARY KEY, historia_id INTEGER, nombre TEXT, respuesta TEXT, fecha TEXT)");

// 1. CONSEJO DEL DÍA
$frases = ["La calma reside en tu interior.", "Tu proceso es único y valioso.", "Sanar no es lineal, sé amable contigo."];
$frase_hoy = $frases[array_rand($frases)];

// 2. ACCIONES (Eliminar y Like)
if (isset($_GET['del'])) {
    $db->prepare("DELETE FROM historias WHERE id = ?")->execute([$_GET['del']]);
    header("Location: index.php"); exit;
}
if (isset($_GET['like'])) {
    $db->prepare("UPDATE historias SET likes = likes + 1 WHERE id = ?")->execute([$_GET['like']]);
    header("Location: index.php"); exit;
}

// 3. PUBLICAR HISTORIA + CONSEJO AUTOMÁTICO
if (isset($_POST['publicar'])) {
    $fecha = date("d/m H:i");
    $stmt = $db->prepare("INSERT INTO historias (nombre, mensaje, avatar, fecha) VALUES (?, ?, ?, ?)");
    $stmt->execute([htmlspecialchars($_POST['nombre']), htmlspecialchars($_POST['mensaje']), $_POST['avatar'], $fecha]);
    $last_id = $db->lastInsertId();

    // Lógica de Guía Resiliencia
    $consejo = "Gracias por sembrar tu historia aquí. Cada palabra tuya ayuda.";
    if (strpos(mb_strtolower($_POST['mensaje']), 'triste') !== false) $consejo = "Permítete sentir. Reconocer tus emociones es el primer paso para sanar.";
    
    $stmt_c = $db->prepare("INSERT INTO respuestas (historia_id, nombre, respuesta, fecha) VALUES (?, ?, ?, ?)");
    $stmt_c->execute([$last_id, "💡 Guía Resiliencia", $consejo, $fecha]);
    header("Location: index.php"); exit;
}

// 4. PUBLICAR COMENTARIO MANUAL
if (isset($_POST['comentar'])) {
    $stmt = $db->prepare("INSERT INTO respuestas (historia_id, nombre, respuesta, fecha) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_POST['historia_id'], htmlspecialchars($_POST['nombre_resp']), htmlspecialchars($_POST['respuesta']), date("d/m H:i")]);
    header("Location: index.php"); exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Espacio Resiliencia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300;500;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg: #f5efe6; --accent: #a89078; --text: #4a4947; }
        body { font-family: 'Quicksand', sans-serif; background: var(--bg); color: var(--text); margin: 0; }
        
        /* Estrellas y Corazones Flotantes */
        .particle { position: fixed; color: var(--accent); opacity: 0.3; animation: float linear infinite; z-index: -1; }
        @keyframes float { 0% { transform: translateY(-10vh) rotate(0deg); } 100% { transform: translateY(110vh) rotate(360deg); } }

        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; padding: 30px 0; }
        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); margin-bottom: 25px; }
        
        input, textarea { width: 100%; border: 1px solid #e2ddd5; border-radius: 10px; padding: 12px; margin-bottom: 10px; box-sizing: border-box; font-family: inherit; outline: none; }
        .btn { background: var(--accent); color: white; border: none; width: 100%; padding: 15px; border-radius: 10px; font-weight: 700; cursor: pointer; }
        
        .mood-sel { display: flex; justify-content: center; gap: 20px; margin: 10px 0 20px; }
        .mood-sel label { cursor: pointer; font-size: 1.3rem; opacity: 0.3; }
        .mood-sel input:checked + i { opacity: 1; color: var(--accent); transform: scale(1.2); }

        /* Estilo de Historias */
        .story { background: white; border-radius: 18px; padding: 20px; margin-bottom: 20px; position: relative; }
        .resp-box { background: #faf8f5; padding: 12px; border-radius: 10px; margin-top: 15px; font-size: 0.9rem; }
        .guia-text { color: var(--accent); font-weight: 700; }
        
        .actions { display: flex; align-items: center; gap: 20px; margin-top: 15px; font-size: 0.85rem; color: var(--accent); }
        .actions a { color: inherit; text-decoration: none; font-weight: 600; cursor: pointer; }
        .del-icon { color: #ccc; margin-left: auto; transition: 0.3s; }
        .del-icon:hover { color: #e17055; }
    </style>
</head>
<body>

<?php // Generar partículas
$parts = ['⭐', '💖', '✨'];
for($i=0; $i<15; $i++) echo "<div class='particle' style='left:".rand(0,95)."%; animation-duration:".rand(10,20)."s; top:-10%;'>".$parts[rand(0,2)]."</div>";
?>

<div class="container">
    <div class="header">
        <h1 style="font-weight: 300;">Espacio Resiliencia</h1>
        <p style="font-style: italic; opacity: 0.7;">"<?php echo $frase_hoy; ?>"</p>
    </div>

    <div class="card">
        <form method="POST">
            <input type="text" name="nombre" placeholder="Tu nombre..." required>
            <textarea name="mensaje" rows="3" placeholder="Comparte algo que inspire o desahogue..." required></textarea>
            <div class="mood-sel">
                <label><input type="radio" name="avatar" value="fa-heart" checked style="display:none;"><i class="fas fa-heart"></i></label>
                <label><input type="radio" name="avatar" value="fa-star" style="display:none;"><i class="fas fa-star"></i></label>
                <label><input type="radio" name="avatar" value="fa-feather" style="display:none;"><i class="fas fa-feather"></i></label>
            </div>
            <button type="submit" name="publicar" class="btn">Publicar en el Muro</button>
        </form>
    </div>

    <?php
    $res = $db->query("SELECT * FROM historias ORDER BY id DESC");
    foreach ($res as $h):
    ?>
        <div class="story">
            <div style="display:flex; justify-content:space-between; font-size:0.8rem; color:#999; margin-bottom:8px;">
                <strong><i class="fas <?php echo $h['avatar']; ?>"></i> <?php echo $h['nombre']; ?></strong>
                <span><?php echo $h['fecha']; ?></span>
            </div>
            <div style="font-size:1.05rem;">"<?php echo $h['mensaje']; ?>"</div>

            <div class="resp-box">
                <?php
                $rs = $db->prepare("SELECT * FROM respuestas WHERE historia_id = ?");
                $rs->execute([$h['id']]);
                foreach ($rs as $r):
                ?>
                    <div style="margin-bottom:8px;">
                        <span class="<?php echo ($r['nombre']=="💡 Guía Resiliencia")?'guia-text':''; ?>"><?php echo $r['nombre']; ?>:</span> <?php echo $r['respuesta']; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="actions">
                <a href="?like=<?php echo $h['id']; ?>"><i class="fas fa-heart"></i> <?php echo $h['likes']; ?> Me gusta</a>
                <span onclick="document.getElementById('f-<?php echo $h['id']; ?>').style.display='block'"><i class="fas fa-comment"></i> Responder</span>
                <a href="?del=<?php echo $h['id']; ?>" class="del-icon" onclick="return confirm('¿Eliminar reflexión?')"><i class="fas fa-trash"></i></a>
            </div>

            <div id="f-<?php echo $h['id']; ?>" style="display:none; margin-top:15px;">
                <form method="POST">
                    <input type="hidden" name="historia_id" value="<?php echo $h['id']; ?>">
                    <input type="text" name="nombre_resp" placeholder="Tu nombre..." required style="font-size:0.8rem;">
                    <textarea name="respuesta" rows="2" placeholder="Escribe un apoyo..." required style="font-size:0.8rem;"></textarea>
                    <button type="submit" name="comentar" class="btn" style="padding:8px; font-size:0.8rem;">Comentar</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>