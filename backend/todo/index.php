<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if($_SERVER['REQUEST_METHOD'] === 'OPTIONS'){
    http_response_code(200);
    exit();
}

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents("php://input"), true);

// Tangkap ID dari URL (mendukung format RESTful /todo/{id})
$kategori_get = isset($_GET['menu']) ? $_GET['menu'] : 'personal';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

switch($method){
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

                // Cek kepemilikan jika kategori personal[cite: 1, 2]
                if ($todo['kategori'] === 'personal' && $todo['user_id'] != $current_user_id) {
                    http_response_code(403);
                    echo json_encode(["status" => "error", "code" => 403, "message" => "Akses ditolak: Bukan tugas Anda"]);
                    exit();
                }

                http_response_code(200);
                echo json_encode(["status" => "success", "code" => 200, "data" => $todo]);
                exit();
            }

            // GET All (Daftar semua tugas berdasarkan menu)[cite: 1, 2]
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

        // Validasi input enum agar tidak bisa diisi sembarang string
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

        if(!empty($lampiran) && strpos($lampiran, 'data:image') === 0){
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

    case 'PUT':
        if($id <= 0){
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => 400, "message" => "ID pada URL tidak valid!"]);
            exit();
        }

        // Cek keberadaan dan kepemilikan data[cite: 1, 2]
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

        if(!empty($lampiran) && strpos($lampiran, 'data:image') === 0){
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
    
    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "code" => 405, "message" => "HTTP METHOD tidak diizinkan"]);
        break;
}
?>