<?php
session_start();
$uFile = __DIR__ . "/users.json";
$users = file_exists($uFile) ? json_decode(file_get_contents($uFile), true) : ["users"=>[]];
$err = "";
if ($_POST) {
    // validar email no repetido
    foreach ($users['users'] as $u) {
        if ($u['email'] === $_POST['email']) { $err = "Email ya registrado."; break; }
    }
    if (!$err) {
        $nuevo = [
            "id" => time(),
            "name" => substr($_POST['name'],0,150),
            "email" => $_POST['email'],
            "password_hash" => password_hash($_POST['password'], PASSWORD_DEFAULT),
            "role" => $_POST['role'],
            "created_at" => date("c")
        ];
        $users['users'][] = $nuevo;
        file_put_contents($uFile, json_encode($users, JSON_PRETTY_PRINT));
        header("Location: index.php"); exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><title>Registrar</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="col-md-6 mx-auto">
    <div class="card">
      <div class="card-body">
        <h3>Registro</h3>
        <?php if($err): ?><div class="alert alert-danger"><?php echo $err; ?></div><?php endif; ?>
        <form method="post">
          <div class="mb-2"><input name="name" class="form-control" placeholder="Nombre" required></div>
          <div class="mb-2"><input name="email" type="email" class="form-control" placeholder="Email" required></div>
          <div class="mb-2"><input name="password" type="password" class="form-control" placeholder="Contraseña" required></div>
          <div class="mb-2">
            <select name="role" class="form-select" required>
              <option value="observador">Observador</option>
              <option value="fiscal">Fiscal</option>
              <option value="defensa">Defensa</option>
              <option value="testigo">Testigo</option>
              <option value="juez">Juez</option>
            </select>
          </div>
          <button class="btn btn-success">Crear cuenta</button>
          <a class="btn btn-link" href="index.php">Volver</a>
        </form>
      </div>
    </div>
  </div>
</div>
</body>
</html>
