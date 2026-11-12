document.addEventListener("DOMContentLoaded", () => {
    const API_URL = 'backend/todo/';
    const pathSegments = window.location.pathname.split('/').filter(Boolean);
    const currentMenu = pathSegments[pathSegments.length - 1] === 'shared' ? 'shared' : 'personal';

    const form = document.querySelector(".todo-form");
    const todoList = document.querySelector(".todo-list");
    const submitBtn = document.querySelector("button[type='submit']");
    const hero = document.getElementById("add");
    const btnTheme = document.getElementById("btn-theme");
    // const placeHolder = document.getElementById("placehold");
    const addLampiranBtn = document.getElementById("addLampiran");
    const cameraCanvas = document.getElementById('cameraCanvas');
    const videoElement = document.getElementById('cameraVideo');
    const batalBtn = document.getElementById('batalBtn');

    let width = 300;
    let height = 240;
    let capturedImage = null;

    let defferredPrompt;
    const installContainer = document.getElementById('installContainer');
    const installBtn = document.getElementById('installBtn');

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        defferredPrompt = e;

        // installBtn.style.display = 'block';
        if(installContainer){
            installContainer.style.display = 'flex';
        }
        if(installBtn){
            installBtn.addEventListener('click', ()=> {
                installContainer.style.display = 'none';
                defferredPrompt.prompt();

                defferredPrompt.userChoice.then((choiceResult) => {
                    if(choiceResult.outcome === 'accepted'){
                        console.log('Pengguna menginstall PWA');
                    } else {
                        console.log('menolak install');
                    }
                    defferredPrompt = null;
                });
            });
        }
    });

    if('serviceWorker' in navigator){
        navigator.serviceWorker.register('sw.js')
            .then(reg => console.log('Service worker berhasil didaftarkan: ', reg.scope))
            .catch(err => console.error('Service Worker Gagal', err));
    }

    window.addEventListener('appinstalled', (evt) => {
        console.log('PWA berhasil diinstall');
        if(installContainer) installContainer.style.display = 'none';
    })

    async function requestNotificationPermission(){
        const result = await Notification.requestPermission();
        if(result === 'denied'){
            console.log('Izin Notifikasi ditolak');
            return;
        }
        console.log('notifikasi diizinkan');
    }

    if('Notification' in window){
        requestNotificationPermission();
    }

    const currentTheme = localStorage.getItem("theme");
    if(currentTheme === "dark"){
        document.body.classList.add("dark-mode");
        btnTheme.textContent = "☀️";
    } else {
        btnTheme.textContent = "🌙";
    }

    btnTheme.addEventListener("click", function() {
        document.body.classList.toggle("dark-mode");
        if (document.body.classList.contains("dark-mode")) {
            localStorage.setItem("theme", "dark");
            btnTheme.textContent = "☀️";
        } else {
            localStorage.setItem("theme", "light");
            btnTheme.textContent = "🌙";
        }
    });

    async function loadTodos(){
        try {
            const response = await fetch(`${API_URL}${currentMenu}`);
            const result = await response.json();

            todoList.innerHTML= "";

            if(response.ok && result.status === 'success' && result.data.length > 0){
                result.data.forEach((todo) => {
                    const li = document.createElement("li");
                    li.className = "todo-item";

                    let namaPriority = "Penting";
                    if(todo.prioritas === "medium") namaPriority = "medium";
                    else if(todo.prioritas === "low") namaPriority = "low";

                    li.innerHTML = `
                        <input type="checkbox" ${todo.selesai == 1 ? "checked": ""} class="toggle-status">
                        <div class="todo-info">
                            <h3 class="${todo.selesai == 1? "done" : ""}">
                                ${escapeHtml(todo.judul)}
                            </h3>
                            <span class="badge ${todo.prioritas}">
                                ${namaPriority}
                            </span>
                            ${todo.waktu_notif ? `<p>Deadline: ${todo.waktu_notif.replace('T', ' ')}</p>` : ""}
                            ${todo.deskripsi ? `<p class="desc">${escapeHtml(todo.deskripsi)}</p>`: ""}

                            ${todo.lampiran ? `
                                <details style="margin-top: 8px;">
                                    <summary style="cursor: pointer; font-weight: bold; font-size: 12px; color: #546cf3;">Lihat Lampiran</summary>
                                    <img src="${todo.lampiran}" alt="Lampiran Tugas" style="margin-top: 5px; width: 100%; max-width: 200px; border-radius: 8px; border: 1px solid #ccc;">
                                </details>
                            `: ""}
                        </div>

                        <div class="todo-actions">
                            <button type="button" class="btn-edit">Edit</button>
                            <button type="button" class="btn-delete">Hapus</button>
                        </div>
                    `;

                    li.querySelector(".btn-delete").addEventListener("click", async function() {
                        if(confirm('Yakin ingin hapus?')){
                            const res = await fetch(`${API_URL}${currentMenu}/${todo.id}`, {
                                method: 'DELETE',
                                headers: { 'Content-Type': 'application/json' }
                            });
                            if(res.ok) loadTodos();
                        }
                    });

                    li.querySelector(".btn-edit").addEventListener("click", function() {
                        document.getElementById("todo-id").value = todo.id;
                        document.getElementById("judul").value = todo.judul;
                        document.getElementById("desc").value = todo.deskripsi || '';
                        document.getElementById("prioritas").value = todo.prioritas;
                        document.getElementById("waktuNotif").value = todo.waktu_notif || '';
                        document.getElementById("inputLampiran").value = todo.lampiran || '';

                        if(batalBtn) batalBtn.style.display = "inline-block";

                        if(todo.lampiran){
                            const context = cameraCanvas.getContext('2d');
                            const img = new Image();
                            img.onload = function(){
                                cameraCanvas.width = width;
                                cameraCanvas.height = height;
                                context.drawImage(img, 0,0, width, height);
                                cameraCanvas.style.display = 'block';
                            };
                            img.src = todo.lampiran;
                            capturedImage = todo.lampiran;
                        } else {
                            cameraCanvas.style.display = 'none';
                            capturedImage = null;
                        }

                        videoElement.style.display = 'none';
                        const stream = videoElement.srcObject;
                        if(stream){
                            stream.getTracks().forEach(track => track.stop());
                            videoElement.srcObject = null;
                        }

                        addLampiranBtn.textContent = "Buka Kamera";
                        if(hero) hero.textContent = "Edit Tugas";
                        if(submitBtn) submitBtn.textContent = "Update Tugas";
                    });

                    li.querySelector('.toggle-status').addEventListener("change", async function() {
                        const newStatus = this.checked ? 1:0;
                        const res = await fetch(`${API_URL}${currentMenu}/${todo.id}`, {
                            method: 'PATCH',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ status: newStatus })
                        });
                        if(res.ok) loadTodos();
                    });

                    todoList.appendChild(li);
                });
            } else {
                todoList.innerHTML =  `<p id="placehold">Tidak Ada Tugas Horee</p>`;
            }
        } catch(error){
            console.error('Gagal Memuat data: ', error);
        }
    }

    if (form) {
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
                lampiran: capturedImage || document.getElementById("inputLampiran").value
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
    }

    function resetForm(){
        form.reset();
        document.getElementById("todo-id").value = "";
        capturedImage = null;
        cameraCanvas.style.display = 'none';
        videoElement.style.display = 'none';
        addLampiranBtn.textContent = "Take Picture";
        if(hero) hero.textContent = "Tambah Tugas Baru";
        if(submitBtn) submitBtn.textContent = "Tambah Tugas";
        if(batalBtn) batalBtn.style.display = "none";
    }

    if(batalBtn) batalBtn.addEventListener('click', resetForm);

    // const request = indexedDB.open("TodoDatabase", 1);

    // request.onerror = function(event) {
    //     console.log("Error: Gagal Membuka index DB", event.target.error);
    // };

    // request.onupgradeneeded = function(event){
    //     db = event.target.result;
    //     if(!db.objectStoreNames.contains("todos")){
    //         db.createObjectStore("todos", {keyPath: "id", autoIncrement: true });
    //     }
    // };

    // request.onsuccess = function(event){
    //     db = event.target.result;
    //     tampilkanTodos();
    // }

    // function tampilkanTodos() {
    //     if(!db) return;

    //     let transaction = db.transaction("todos", "readonly");
    //     let store = transaction.objectStore("todos");
    //     let requestGetAll = store.getAll();

    //     requestGetAll.onsuccess = function(event){
    //         let todos = event.target.result;
    //         todoList.innerHTML = "";

    //         if (todos.length === 0) {
    //             todoList.appendChild(placeHolder);
    //             return;
    //         }

    //         todos.forEach((todo) => {
    //             const li = document.createElement("li");
    //             li.className = "todo-item";

    //             let namaPriority = "Penting";
    //             if (todo.prioritas === "medium") {
    //                 namaPriority = "Sedang";
    //             } else if (todo.prioritas === "low") {
    //                 namaPriority = "Rendah";
    //             }

    //             li.innerHTML = `
    //                 <input type="checkbox" ${todo.selesai ? "checked" : ""}>
    //                 <div class="todo-info">
    //                     <h3 class="${todo.selesai ? "done" : ""}">
    //                         ${todo.judul}
    //                     </h3>
    //                     <span class="badge ${todo.prioritas}">
    //                         ${namaPriority}
    //                     </span>
    //                     ${todo.waktuNotif ? `<p>Deadline: ${todo.waktuNotif.replace('T', ' ')}</p>` : ""}
    //                     ${todo.desc ? `<p class="desc">${todo.desc}</p>` : ""}

    //                     ${todo.lampiran ? `
    //                         <details style="margin-top: 8px;">
    //                             <summary style="cursor: pointer; font-size: 12px; font-weight: bold; color: #546cf3;">Lihat Lampiran</summary>
    //                             <img src="${todo.lampiran}" alt="Lampiran Tugas" style="margin-top: 5px; width: 100%; max-width: 200px; border-radius: 8px; border: 1px solid #ccc;">
    //                         </details>
    //                     ` : ""}
    //                 </div>

    //                 <div class="todo-actions">
    //                     <button type="button" class="btn-edit">Edit</button>
    //                     <button type="button" class="btn-delete">Hapus</button>
    //                 </div>
    //             `;

    //             li.querySelector(".btn-delete").addEventListener("click", function() {
    //                 let transaction = db.transaction("todos", "readwrite");
    //                 let store = transaction.objectStore("todos");
    //                 let deleteReq = store.delete(todo.id);

    //                 deleteReq.onsuccess = function () {
    //                     tampilkanTodos();
    //                 }
    //             });

    //             li.querySelector(".btn-edit").addEventListener("click", function() {
    //                 editingIndex = todo.id;
    //                 document.getElementById("judul").value = todo.judul;
    //                 document.getElementById("desc").value = todo.desc;
    //                 document.getElementById("priority").value = todo.prioritas;
    //                 document.getElementById("waktuNotif").value = todo.waktuNotif || "";

    //                 batalBtn.hidden = false;

    //                 if(todo.lampiran){
    //                     const context = cameraCanvas.getContext('2d');
    //                     const img = new Image();
    //                     img.onload = function() {
    //                         cameraCanvas.width = width;
    //                         cameraCanvas.height = height;
    //                         context.drawImage(img, 0, 0, width, height);
    //                         cameraCanvas.style.display = 'block';
    //                     };
    //                     img.src = todo.lampiran;
    //                     capturedImage = todo.lampiran;
    //                 } else {
    //                     cameraCanvas.style.display = 'none';
    //                     capturedImage = null;
    //                 }

    //                 videoElement.style.display = 'none';
    //                 const stream = videoElement.srcObject;
    //                 if(stream){
    //                     stream.getTracks().forEach(track => track.stop());
    //                     videoElement.srcObject = null;
    //                 }

    //                 addLampiranBtn.textContent = "Buka Kamera";
    //                 hero.textContent = "Edit Tugas";
    //                 submitBtn.textContent = "Update Tugas";
    //             });

    //             li.querySelector('input[type="checkbox"]').addEventListener("change", function() {
    //                 todo.selesai = this.checked;
    //                 let transaction = db.transaction("todos", "readwrite");
    //                 let store = transaction.objectStore("todos");
    //                 let putReq = store.put(todo);

    //                 putReq.onsuccess = function(){
    //                     tampilkanTodos();
    //                 }
    //             });

    //             todoList.appendChild(li);
    //         });
    //     }
    // }

    function scheduleNotification(judul, desc, waktuNotif) {
        if (!waktuNotif) return;
        const targetTime = new Date(waktuNotif).getTime();
        const now = new Date().getTime();
        const tenMinutesBefore = targetTime - (10 * 60 * 1000);
        const delay = tenMinutesBefore - now;

        if (delay > 0) {
            setTimeout(() => {
                if (navigator.serviceWorker.controller) {
                    navigator.serviceWorker.controller.postMessage({
                        type: 'REMINDER',
                        judul: judul,
                        desc: `Pengingat: 10 menit lagi menuju waktu ${waktuNotif.replace('T', ' ')}`
                    });
                }
            }, delay);
        }
    }

    function triggerNewTaskNotification(judul, desc) {
        if (navigator.serviceWorker.controller) {
            navigator.serviceWorker.controller.postMessage({
                type: 'NEW_TODO',
                judul: judul,
                desc: desc
            });
        }
    }

    // form.addEventListener("submit", function(e) {
    //     e.preventDefault();

    //     const judul = document.getElementById("judul").value;
    //     const desc = document.getElementById("desc").value;
    //     const prioritas = document.getElementById("priority").value;
    //     const waktuNotif = document.getElementById("waktuNotif").value;

    //     let transaction = db.transaction("todos", "readwrite");
    //     let store = transaction.objectStore("todos");

    //     if (editingIndex !== null) {
    //         let getReq = store.get(editingIndex);
    //         getReq.onsuccess = function(event){
    //             let todoLama = event.target.result;
    //             let todoBaru = {
    //                 ...todoLama,
    //                 judul: judul,
    //                 desc: desc,
    //                 prioritas: prioritas,
    //                 waktuNotif: waktuNotif,
    //                 lampiran: capturedImage
    //             };
    //             store.put(todoBaru);
    //             triggerNewTaskNotification(judul, desc);
    //             scheduleNotification(judul, desc, waktuNotif);
    //         };

    //         editingIndex = null;
    //         submitBtn.textContent = "Tambah Tugas";
    //         hero.textContent = "Tambah Tugas Baru";
    //     } else {
    //         let todoBaru = {
    //             judul: judul, 
    //             desc: desc,
    //             prioritas: prioritas,
    //             waktuNotif: waktuNotif,
    //             selesai: false,
    //             lampiran: capturedImage
    //         };
    //         store.add(todoBaru);
    //         triggerNewTaskNotification(judul, desc);
    //         scheduleNotification(judul, desc, waktuNotif);
    //     }

    //     transaction.oncomplete = function(){
    //         form.reset();
    //         tampilkanTodos();
    //         capturedImage = null;
    //         cameraCanvas.style.display = 'none';
    //         videoElement.style.display = 'none';
    //         addLampiranBtn.textContent = "Buka Kamera";

    //         batalBtn.hidden = true;
    //     }
    // });

    function startCamera(){
        navigator.mediaDevices.getUserMedia({ video: true, audio: false })
        .then(stream => {
            videoElement.srcObject = stream;
            videoElement.style.display = 'block'; 
            videoElement.play();

            cameraCanvas.style.display = 'none';
            addLampiranBtn.textContent = "Take Picture"; 
        })
        .catch(err => {
            console.error("Gagal mengakses kamera: ", err);
            alert("Tidak dapat mengakses kamera. Pastikan izin kamera diizinkan.");
        });
    }

    addLampiranBtn.addEventListener('click', () => {
        const stream = videoElement.srcObject;
        const isCameraActive = stream && videoElement.style.display !== 'none';

        const oldPreview = document.getElementById('oldPreview');
        if(oldPreview){
            oldPreview.style.display = "none";
        }

        if (!isCameraActive) {
            startCamera();
        } else {
            const context = cameraCanvas.getContext('2d');
            if(width && height){
                cameraCanvas.width = width;
                cameraCanvas.height = height;
                context.drawImage(videoElement, 0, 0, width, height);
                const data = cameraCanvas.toDataURL('image/png');

                cameraCanvas.style.display = 'block';
                capturedImage = data;

                document.getElementById('inputLampiran').value = capturedImage;

                stream.getTracks().forEach(track => track.stop());
                videoElement.srcObject = null;
                videoElement.style.display = 'none';

                addLampiranBtn.textContent = "Ambil Ulang Foto / Buka Kamera";
            }
        }
    });

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, m => map[m]);
    }

    loadTodos();

    // batalBtn.addEventListener('click', () => {
    //     form.reset();
    //     editingIndex = null;
    //     hero.textContent = "Tambah Tugas Baru"; 
    //     submitBtn.textContent = "Tambah Tugas"; 
    //     capturedImage = null;
    //     cameraCanvas.style.display = 'none';  
    //     videoElement.style.display = 'none'; 
    //     addLampiranBtn.textContent = "Take Picture"; 
    //     batalBtn.hidden = true; 
    // });
});