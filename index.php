<?php
// index.php (letakkan di root folder utama proyek Anda)
$kategori = isset($_GET['menu']) ? $_GET['menu'] : 'personal';

include 'header.php';
include 'menu-bar.php';
?>

<div class="container">
    <main class="panel-kiri">
        <section class="list" aria-labelledby="heading-tugas">
            <h2 id="heading-tugas" tabindex="-1">Daftar Tugas</h2>
            <ul class="todo-list" aria-live="polite">
                <p id="placehold">Memuat Tugas...</p>
            </ul>
        </section>
    </main>

    <aside class="panel-kanan" aria-label="add">
        <section class="form">
            <h2 id="add">Tambah Tugas Baru</h2>
            <form class="todo-form">
                <input type="hidden" name="id" id="todo-id" value="">
                <input type="hidden" name="lampiran" id="inputLampiran" value="">

                <label for="judul">Judul Tugas</label><br>
                <input type="text" id="judul" name="judul" placeholder="Masukkan Judul..." required/><br>

                <label for="desc">Deskripsi Tugas</label><br>
                <textarea id="desc" name="desc" placeholder="Masukkan Deskripsi..." rows="3"></textarea><br>

                <label for="waktuNotif">Deadline</label><br>
                <input type="datetime-local" id="waktuNotif" name="waktuNotif" required/><br>
            
                <label for="prioritas">Prioritas</label><br>
                <select id="prioritas" name="prioritas" required>
                    <option value="high">Penting</option>
                    <option value="medium">Sedang</option>
                    <option value="low">Ringan</option>
                </select>

                <label for="addLampiran">Tambahkan Lampiran</label><br><br>
                <video id="cameraVideo" autoplay playsinline style="width: 100%; max-width: 300px; display: none; border-radius: 10px; margin-bottom: 10px;"></video>
                <canvas id="cameraCanvas" style="display: none; width: 100%; max-width: 200px; border-radius: 8px; margin-bottom: 10px;"></canvas>

                <button id="addLampiran" type="button" title="Take Picture">Take Picture</button>
                <hr>
                <div class="submitContainer">
                    <button type="submit" title="Simpan" class="btn-edit">Tambah Tugas</button>
                    <button type="button" id="batalBtn" class="btn-delete" style="display:none;">Batal</button>
                </div>
            </form>
        </section>
    </aside>
</div>

<?php 
include 'install-btn.php'; 
include 'footer.php'; 
?>