# [E07] The Surface Realm - Todo List App

Tugas membuat tampilan **Todo List** menggunakan HTML dan CSS sesuai dengan kriteria.

| Nama                | NRP        |  Kelas     |
| ------------------- | ---------- | ---------- |
| Muhammad Fahmi Ilmi | 5025251141 | PWEB A     |  

---

## 1. Deploy the Todo App (frontend, REST API, and MySQL) to shared hosting  
Untuk Mendeploy TODO APP ini saya menggunakan shared hosting dari Farmedia.cloud  
![Farmedia.cloud](assets/image-A.png)  

## 2. Move Credential To .env  
.env.example  
```js
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=todoku
DB_USERNAME=admin
DB_PASSWORD=admin123
```
  
config.php  
```js
...
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$host = $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? 'localhost';
$port = $_ENV['DB_PORT'] ?? $_SERVER['DB_PORT'] ?? '';
$db   = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? '';
$user = $_ENV['DB_USERNAME'] ?? $_SERVER['DB_USERNAME'] ?? '';
$pass = $_ENV['DB_PASSWORD'] ?? $_SERVER['DB_PASSWORD'] ?? '';
$charset = 'utf8mb4';
```

## 3. Export Dan Import Database  
![Export import Databse](assets/image-B.png)  

## 4. Buat Subdomain Khusus untuk TODOKU  
![subdoomain](assets/image-C.png)  

## 5. SSL Certificate  
![certificate](assets/image-D.png)  

## 6. File Manager  
![File Manager](assets/image-E.png)  

## 7. Website Todoku Sudah berhasil diakses publik  
Todoku Bisa Diakses melalui: https://todo.ikiaku.my.id  
![web](assets/image-F.png)

