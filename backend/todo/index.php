<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if($_SERVER['REQUEST_METHOD'] === 'OPTIONS'){
    http_response_code(200);
    exit();
}

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents("php://input"), true);

switch($method){
    case 'GET':
        $kategori = $_GET['menu'] ?? 'personal';

        if($kategori !== 'personal' && $kategori !== 'shared'){
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => 400, "message" => "Kategori Tidak Valid"]);
            exit();
        }

        try {
            if($kategori === 'personal'){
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

        if(empty($judul) || empty($waktuNotif)){
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => "400", "message" => "Judul dan Deadline Wajib Diisi"]);
            exit();
        }

        $desc = $input['desc'] ?? '';
        $prioritas = $input['prioritas'] ?? 'medium';
        $kategori = $input['kategori'] ?? 'personal';
        $lampiran = $input['lampiran'] ?? '';

        $upload_dir = "../../uploads/";
        if(!is_dir($upload_dir)){
            mkdir($upload_dir, 0777, true);
        }

        $path_file = $lampiran;
        if(!empty($lampiran) && strpos($lampiran, 'data:image') === 0){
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
        $id = intval($input['id'] ?? 0);
        $judul = trim($input['judul'] ?? '');
        $waktuNotif = $input['waktuNotif'] ?? '';

        if($id <= 0 || empty($judul) || empty($waktuNotif)){
            http_response_code(400);
            echo json.encode(["status" => "error", "code" => 400, "message" => "ID, Judul, Deadline Wajib diisi!"]);
            exit();
        }

        $desc = $input['desc'] ?? '';
        $prioritas = $input['prioritas'] ?? 'medium';
        $lampiran = $input['lampiran'] ?? '';

        $upload_dir = "../../uploads/";
        if(!is_dir($upload_dir)){
            mkdir($upload_dir, 0777, true);
        }

        $path_file = $lampiran;
        if(!empty($lampiran) && strpos($lampiran, 'data:image') === 0){
            $old_stmt = $pdo->prepare("SELECT lampiran FROM todos WHERE id = ?");
            $old_stmt->execute([$id]);
            $old_row = $old_stmt->fetch();
            if($old_row && !empty($old_row['lampiran']) && file_exists("../../". $old_row['lampiran'])){
                unlink("../../" . $old_row['lampiran']);
            }

            list(, $lampiran_data) = explode(',', $lampiran);
            $filename = 'foto_' . time() . '.png';
            $path_file = 'uploads/' . $filename;
            file_put_contents("../../" . $path_file, base64_decode($lampiran_data));
        }

        try {
            $stmt = $pdo->prepare("UPDATE todos SET judul = ?, deskripsi = ?, waktu_notif=?, prioritas=?, lampiran=? WHERE id=?");
            $stmt->execute([$judul, $desc, $waktuNotif, $prioritas, $path_file, $id]);

            if($stmt->rowCount() > 0){
                http_response_code(200);
                echo json_encode(["status" => "success", "code" => 200, "message" => "Berhasil Memperbarui Tugas"]);
            } else {
                http_response_code(404);
                echo json_encode(["status" => "error", "code" => 404, "message" => "Tugas tidak ditemukan"]);
            }
        } catch(Exception $e){
            http_response_code(500);
            echo json_encode(["status" => "error", "code" => 500, "message" => $e->getMessage()]);
        }
        break;
    
    case 'PATCH':
        $id = intval($input['id'] ?? 0);
        $status = isset($input['status']) ? intval($input['status']) : null;

        if($id <= 0 || $status === null){
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => 400, "message" => "ID atau Status Tidak Valid"]);
            exit();
        }

        try {
            $stmt = $pdo->prepare("UPDATE todos SET selesai = ? WHERE id = ?");
            $stmt->execute([$status, $id]);

            if($stmt->rowCount() > 0){
                http_response_code(200);
                echo json_encode(["status" => "success", "code" => 200, "message" => "Status Berhasil Diperbarui"]);
            } else {
                http_response_code(404);
                echo json_encode(["status" => "error", "code" => 404, "message" => "Tugas Tidak Ditemukan"]);
            }
        } catch(Exception $e){
            http_response_code(500);
            echo json_encode(["status" => "error", "code" => 500, "message" => $e->getMessage()]);
        }
        break;

    case 'DELETE':
        $id = intval($input['id'] ?? 0);

        if($id <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "error", "code" => 400, "message" => "ID Tidak Valid"]);
            exit();
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM todos WHERE id = ?");
            $stmt->execute([$id]);

            if($stmt->rowCount() > 0){
                http_response_code(200);
                echo json_encode(["status" => "success", "code" => 200, "message" =>"Tugas Berhasil Dihapus"]);
            } else {
                http_response_code(404);
                echo json_encode(["status" => "error", "code" => 404, "message" => "Tugas Tidak Ditemukan"]);
            }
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