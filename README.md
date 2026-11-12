# [E06] The Endpoint of Portals - Todo List App

Tugas membuat tampilan **Todo List** menggunakan HTML dan CSS sesuai dengan kriteria.

| Nama                | NRP        |  Kelas     |
| ------------------- | ---------- | ---------- |
| Muhammad Fahmi Ilmi | 5025251141 | PWEB A     |  

## 1. Migrate CRUD Backend into REST API   
### 1.1. Buat Folder `backend`  
```
Todoku/
├── backend/
│   └── todo/
│   │   └── index.php
│   │   └── .htaccess
└── └── config.php  
```
### 1.2. Konfigurasi Koneksi database menggunakan PDO dan membuat user autentikasi dengan JWT (user dibuat dengan username `User_` + random angka kemudian disimpan di database dan cookie)  
`/backend/config.php`
```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$host = "localhost; port=3307";
$db = "db_todo";
$user = "root";
$pass = "";
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch(\PDOException $e){
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(["status" => "error", "code" => 500, "message" => "koneksi database gagal: " . $e->getMessage()]);
    exit();
}

$secret_key = "IniAdalahSecretKeySuperPanjangDanAmanUntukJWT_2026!@#";
$cookie_name = "user_jwt_token";
$current_user_id = null;

if(!isset($_COOKIE[$cookie_name])) {
    $unique_name = "User_" . substr(md5(mt_rand()), 0, 6);
    $stmt = $pdo->prepare("INSERT INTO users(username, nama_lengkap) VALUE (?, ?)");
    $stmt -> execute([$unique_name, $unique_name]);
    $new_user_id = $pdo->lastInsertId();

    $payload = [
        "iat" => time(),
        "exp" => time() + (86400*30),
        "data" => ["id" => $new_user_id]
    ];

    $jwt = JWT::encode($payload, $secret_key, 'HS256');
    setcookie($cookie_name, $jwt, time() + (86400 * 30), "/", "", false, true);
    $current_user_id = $new_user_id;
} else {
    try {
        $jwt = $_COOKIE[$cookie_name];
        $decoded = JWT::decode($jwt, new Key($secret_key, 'HS256'));
        $current_user_id = $decoded->data->id;
    } catch(Exception $e){
        setcookie($cookie_name, "", time() -3600, "/");
        http_response_code(401);
        echo json_encode(["status" => "error", "code" => 401, "message" => "Token Autentikasi tidak valid atau kadaluarsa"]);
        exit();
    }
}
?>
```
### 1.3. Membuat HTTP Method Router di `/backend/todo/index.php` 
| METHOD              | PERSONAL               |  SHARED     |
| ------------------- | ----------             | ---------- |
| `GET`               | `/backend/todo/personal` | `/backend/todo/shared`   | 
| `POST`               | `/backend/todo/` | `/backend/todo/`   | 
| `PUT`               | `/backend/todo/personal/{id}` | `/backend/todo/shared/{id}`   | 
| `PATCH`               | `/backend/todo/personal/{id}` | `/backend/todo/shared/{id}`   | 
| `DELETE`               | `/backend/todo/personal/{id}` | `/backend/todo/shared/{id}`   | 

### 1.3.1. Method `GET`: `/backend/todo/personal` ATAU `/backend/todo/shared` Digunakan Untuk Mengambil data Todo  
`/backend/todo/index.php`
```php
case 'GET':
        try {
            // GET 1 data spesifik berdasarkan ID (GET /todo/{id})
            if ($id > 0) {
                $stmt = $pdo->prepare("SELECT * FROM todos WHERE id = ?");
                $stmt->execute([$id]);
                $todo = $stmt->fetch();

                if (!$todo) {
                    http_response_code(404);
                    echo json_encode(["status" => "error", "code" => 404, "message" => "Tugas tidak ditemukan"]);
                    exit();
                }

                // Cek kepemilikan jika kategori personal
                if ($todo['kategori'] === 'personal' && $todo['user_id'] != $current_user_id) {
                    http_response_code(403);
                    echo json_encode(["status" => "error", "code" => 403, "message" => "Akses ditolak: Bukan tugas Anda"]);
                    exit();
                }

                http_response_code(200);
                echo json_encode(["status" => "success", "code" => 200, "data" => $todo]);
                exit();
            }

            // GET All (Daftar semua tugas berdasarkan menu)
            if($kategori_get !== 'personal' && $kategori_get !== 'shared'){
                http_response_code(400);
                echo json_encode(["status" => "error", "code" => 400, "message" => "Kategori Tidak Valid"]);
                exit();
            }

            if($kategori_get === 'personal'){
                $stmt = $pdo->prepare("SELECT * FROM todos WHERE kategori = 'personal' AND user_id = ?");
                $stmt->execute([$current_user_id]);
            } else {
                $stmt = $pdo->query("SELECT * FROM todos WHERE kategori = 'shared'");
            }
            $todos = $stmt->fetchAll();

            http_response_code(200);
            echo json_encode(["status" => "success", "code" => 200, "data" => $todos]);
        } catch(Exception $e){
            http_response_code(500);
            echo json_encode(["status" => "error", "code" => 500, "message" => $e->getMessage()]);
        }
        break;
```
DI CLIENT `script.js`  
```js
...
const API_URL = 'backend/todo/';
    const pathSegments = window.location.pathname.split('/').filter(Boolean);
    const currentMenu = pathSegments[pathSegments.length - 1] === 'shared' ? 'shared' : 'personal';
...
async function loadTodos(){
        try {
            const response = await fetch(`${API_URL}${currentMenu}`);
            const result = await response.json();
...
```
HASIL `GET`<br>  
![GET PostMan](assets/E06-2.png)  
![GET shared](assets/E06.png)  
![GET shared](assets/E06-1.png)  

### 1.3.2. Method `POST`: `/backend/todo/` Digunakan untuk Menambah Todo Baru  
`/backend/todo/index.php`  
```php
case 'POST':
        $judul = trim($input['judul'] ?? '');
        $waktuNotif = $input['waktuNotif'] ?? '';
        $prioritas = $input['prioritas'] ?? 'medium';
        $kategori = $input['kategori'] ?? 'personal';

        if(empty($judul) || empty($waktuNotif)){
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => 400, "message" => "Judul dan Deadline Wajib Diisi"]);
            exit();
        }

        $allowed_priorities = ['low', 'medium', 'high'];
        $allowed_categories = ['personal', 'shared'];
        if (!in_array($prioritas, $allowed_priorities) || !in_array($kategori, $allowed_categories)) {
            http_response_code(422); 
            echo json_encode(["status" => "error", "code" => 422, "message" => "Nilai prioritas atau kategori tidak valid"]);
            exit();
        }

        $desc = $input['desc'] ?? '';
        $lampiran = $input['lampiran'] ?? '';
        $path_file = $lampiran;

        if(!empty($lampiran) && strpos($lampiran, 'data:assets/E06') === 0){
            $upload_dir = "../../uploads/";
            if(!is_dir($upload_dir)){
                mkdir($upload_dir, 0777, true);
            }
            list(, $lampiran_data) = explode(',', $lampiran);
            $filename = 'foto_' . time() . '.png';
            $path_file = 'uploads/' . $filename;
            file_put_contents("../../" . $path_file, base64_decode($lampiran_data));
        }

        try {
            $uid = ($kategori === 'personal') ? $current_user_id : null;
            $stmt = $pdo->prepare("INSERT INTO todos (user_id, judul, deskripsi, waktu_notif, prioritas, lampiran, kategori) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$uid, $judul, $desc, $waktuNotif, $prioritas, $path_file, $kategori]);

            http_response_code(201);
            echo json_encode(["status" => "success", "code" => 201, "message" => "Berhasil Membuat Tugas Baru"]);
        } catch(Exception $e){
            http_response_code(500);
            echo json_encode(["status" => "error", "code" => 500, "message" => $e->getMessage()]);
        }
        break;
```

DI CLIENT `script.js`  
```js
form.addEventListener("submit", async function(e) {
            e.preventDefault();

            const id = document.getElementById("todo-id").value;
            const judul = document.getElementById("judul").value;
            const desc = document.getElementById("desc").value;
            const prioritas = document.getElementById("prioritas").value;
            const waktuNotif = document.getElementById("waktuNotif").value;

            const payload = {
                id: id, 
                judul: judul,
                desc: desc,
                prioritas: prioritas,
                waktuNotif: waktuNotif,
                kategori: currentMenu,
                lampiran: capturedassets/E06 || document.getElementById("inputLampiran").value
            }

            const methodType = id ? 'PUT':'POST';

            try {
                const endpoint = id ? `${API_URL}${currentMenu}/${id}` : API_URL;
                const res = await fetch(endpoint, {
                    method: methodType,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                const result = await res.json();
                if(res.ok && result.status === 'success'){
                    if (Notification.permission === "granted") {
                        new Notification(id ? "Todo Telah Diupdate!" : "Todo Baru Telah Ditambahkan!", {
                            body: `Judul: ${judul}\n${desc ? 'Deskripsi: ' + desc : 'Segera selesaikan tugasmu.'}`
                        });
                    }
                    resetForm();
                    loadTodos();
                } else {
                    alert("Gagal menyimpan: "+ (result.message || 'Kesalahan server'));
                }
            } catch(err){
                console.error("Error submitting form:", err);
            }
        });
```

HASIL `POST` <br>  
![POST postman](assets/E06-5.png)  
![POST shared](assets/E06-3.png)  
![POST shared](assets/E06-4.png)  

### 1.3.3. Method `PUT`: `/backend/todo/personal/{id}` ATAU `/backend/todo/shared/{id}` Digunakan Untuk Mengedit Todo yang sudah Ada  
`/backend/todo/index.php`  
```php
case 'PUT':
        if($id <= 0){
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => 400, "message" => "ID pada URL tidak valid!"]);
            exit();
        }

        $check_stmt = $pdo->prepare("SELECT * FROM todos WHERE id = ?");
        $check_stmt->execute([$id]);
        $existing_todo = $check_stmt->fetch();

        if (!$existing_todo) {
            http_response_code(404);
            echo json_encode(["status" => "error", "code" => 404, "message" => "Tugas tidak ditemukan"]);
            exit();
        }

        if ($existing_todo['kategori'] === 'personal' && $existing_todo['user_id'] != $current_user_id) {
            http_response_code(403);
            echo json_encode(["status" => "error", "code" => 403, "message" => "Akses ditolak: Tidak berhak mengubah tugas ini"]);
            exit();
        }

        $judul = trim($input['judul'] ?? '');
        $waktuNotif = $input['waktuNotif'] ?? '';
        $prioritas = $input['prioritas'] ?? 'medium';

        if(empty($judul) || empty($waktuNotif)){
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => 400, "message" => "Judul dan Deadline Wajib diisi!"]);
            exit();
        }

        if (!in_array($prioritas, ['low', 'medium', 'high'])) {
            http_response_code(422);
            echo json_encode(["status" => "error", "code" => 422, "message" => "Prioritas tidak valid"]);
            exit();
        }

        $desc = $input['desc'] ?? '';
        $lampiran = $input['lampiran'] ?? '';
        $path_file = $existing_todo['lampiran'];

        if(!empty($lampiran) && strpos($lampiran, 'data:assets/E06') === 0){
            $upload_dir = "../../uploads/";
            if(!is_dir($upload_dir)){
                mkdir($upload_dir, 0777, true);
            }
            if(!empty($existing_todo['lampiran']) && file_exists("../../". $existing_todo['lampiran'])){
                unlink("../../" . $existing_todo['lampiran']);
            }
            list(, $lampiran_data) = explode(',', $lampiran);
            $filename = 'foto_' . time() . '.png';
            $path_file = 'uploads/' . $filename;
            file_put_contents("../../" . $path_file, base64_decode($lampiran_data));
        }

        try {
            $stmt = $pdo->prepare("UPDATE todos SET judul = ?, deskripsi = ?, waktu_notif = ?, prioritas = ?, lampiran = ? WHERE id = ?");
            $stmt->execute([$judul, $desc, $waktuNotif, $prioritas, $path_file, $id]);

            http_response_code(200);
            echo json_encode(["status" => "success", "code" => 200, "message" => "Berhasil Memperbarui Tugas"]);
        } catch(Exception $e){
            http_response_code(500);
            echo json_encode(["status" => "error", "code" => 500, "message" => $e->getMessage()]);
        }
        break;
```
DI CLIENT `script.js`  
```js
...
form.addEventListener("submit", async function(e) {
            e.preventDefault();

            const id = document.getElementById("todo-id").value;
            const judul = document.getElementById("judul").value;
            const desc = document.getElementById("desc").value;
            const prioritas = document.getElementById("prioritas").value;
            const waktuNotif = document.getElementById("waktuNotif").value;

            const payload = {
                id: id, 
                judul: judul,
                desc: desc,
                prioritas: prioritas,
                waktuNotif: waktuNotif,
                kategori: currentMenu,
                lampiran: capturedassets/E06 || document.getElementById("inputLampiran").value
            }

            const methodType = id ? 'PUT':'POST';

            try {
                const endpoint = id ? `${API_URL}${currentMenu}/${id}` : API_URL;
                const res = await fetch(endpoint, {
                    method: methodType,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                const result = await res.json();
                if(res.ok && result.status === 'success'){
                    if (Notification.permission === "granted") {
                        new Notification(id ? "Todo Telah Diupdate!" : "Todo Baru Telah Ditambahkan!", {
                            body: `Judul: ${judul}\n${desc ? 'Deskripsi: ' + desc : 'Segera selesaikan tugasmu.'}`
                        });
                    }
                    resetForm();
                    loadTodos();
                } else {
                    alert("Gagal menyimpan: "+ (result.message || 'Kesalahan server'));
                }
            } catch(err){
                console.error("Error submitting form:", err);
            }
        });
...
```
HASIL `PUT`<br>  
![PUT shared](assets/E06-6.png)  
![PUT shared](assets/E06-7.png)  

### 1.3.4. Method `PATCH`: `/backend/todo/personal/{id}` ATAU `/backend/todo/shared/{id}` Digunakan untuk Update status Todo Selesai/belum  
`/backend/todo/index.php`
```php
case 'PATCH':
        if($id <= 0 || !isset($input['status'])){
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => 400, "message" => "ID atau Status Tidak Valid"]);
            exit();
        }

        $status = intval($input['status']);

        $check_stmt = $pdo->prepare("SELECT * FROM todos WHERE id = ?");
        $check_stmt->execute([$id]);
        $existing_todo = $check_stmt->fetch();

        if (!$existing_todo) {
            http_response_code(404);
            echo json_encode(["status" => "error", "code" => 404, "message" => "Tugas Tidak Ditemukan"]);
            exit();
        }

        if ($existing_todo['kategori'] === 'personal' && $existing_todo['user_id'] != $current_user_id) {
            http_response_code(403);
            echo json_encode(["status" => "error", "code" => 403, "message" => "Akses ditolak"]);
            exit();
        }

        try {
            $stmt = $pdo->prepare("UPDATE todos SET selesai = ? WHERE id = ?");
            $stmt->execute([$status, $id]);

            http_response_code(200);
            echo json_encode(["status" => "success", "code" => 200, "message" => "Status Berhasil Diperbarui"]);
        } catch(Exception $e){
            http_response_code(500);
            echo json_encode(["status" => "error", "code" => 500, "message" => $e->getMessage()]);
        }
        break;
```

DI CLIENT `script.js`  
```js
...
li.querySelector('.toggle-status').addEventListener("change", async function() {
    const newStatus = this.checked ? 1:0;
        const res = await fetch(`${API_URL}${currentMenu}/${todo.id}`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: newStatus })
        });
    if(res.ok) loadTodos();
});
...
```

HASIL `PATCH` <br>  
![PATCH shared](assets/E06-8.png)  
![PATCH shared](assets/E06-9.png)  

### 1.3.5. Method `DELETE`: `/backend/todo/personal/{id}` ATAU `/backend/todo/shared/{id}` Digunakan untuk menghapus Todo Berdasarkan id  
`/backend/todo/index.php`
```php

    case 'DELETE':
        if($id <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => 400, "message" => "ID Tidak Valid"]);
            exit();
        }

        $check_stmt = $pdo->prepare("SELECT * FROM todos WHERE id = ?");
        $check_stmt->execute([$id]);
        $existing_todo = $check_stmt->fetch();

        if (!$existing_todo) {
            http_response_code(404);
            echo json_encode(["status" => "error", "code" => 404, "message" => "Tugas Tidak Ditemukan"]);
            exit();
        }

        if ($existing_todo['kategori'] === 'personal' && $existing_todo['user_id'] != $current_user_id) {
            http_response_code(403);
            echo json_encode(["status" => "error", "code" => 403, "message" => "Akses ditolak"]);
            exit();
        }

        try {
            if(!empty($existing_todo['lampiran']) && file_exists("../../". $existing_todo['lampiran'])){
                unlink("../../" . $existing_todo['lampiran']);
            }

            $stmt = $pdo->prepare("DELETE FROM todos WHERE id = ?");
            $stmt->execute([$id]);

            http_response_code(200);
            echo json_encode(["status" => "success", "code" => 200, "message" => "Tugas Berhasil Dihapus"]);
        }catch(Exception $e){
            http_response_code(500);
            echo json_encode(["status" => "error", "code" => 500, "message" => $e->getMessage()]);
        }
        break;
``` 
DI CLIENT `script.js`  
```js
li.querySelector(".btn-delete").addEventListener("click", async function() {
    if(confirm('Yakin ingin hapus?')){
        const res = await fetch(`${API_URL}${currentMenu}/${todo.id}`, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' }
        });
        if(res.ok) loadTodos();
    }
});
```

HASIL `DELETE` <br>  
![DELETE shared](assets/E06-10.png)  
![DELETE shared](assets/E06-11.png)  

## 2. Implement The Correct Response Code  
### 2.1. GET `200 OK`  
![GET shared](assets/E06-1.png) 
### 2.2 POST `201 CREATED`
![POST shared](assets/E06-4.png)  
### 2.3. PUT `200 OK`  
![PUT shared](assets/E06-7.png)  
### 2.4. PACTH `200 OK`  
![PATCH shared](assets/E06-9.png)  
### 2.5. DELETE `200 OK`  
![DELETE shared](assets/E06-11.png)  

## 3. Implement The Wrong Response Code  
### 3.1. Contoh Saat User Tidak Valid  
![User TIdak Valid](assets/E06-12.png)
### 3.2. Contoh Saat TODO Not Found  
![Todo Not Found](assets/E06-13.png)  

--- 
## SEKIAN TERIMAKASIH