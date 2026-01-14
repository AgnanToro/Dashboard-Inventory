<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard Inventory</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body{font-family:Arial;padding:20px;background:#f5f5f5}.container{max-width:1200px;margin:0 auto;background:#fff;padding:30px;border-radius:5px}
        .filter-box{display:flex;gap:10px;margin:20px 0}.filter-box input,.filter-box select{padding:8px;border:1px solid #ddd;border-radius:3px}.filter-box input{flex:1}
        table{width:100%;border-collapse:collapse;margin-top:20px}th,td{padding:10px;text-align:left;border-bottom:1px solid #ddd}th{background:#f8f9fa}
        .badge{padding:3px 10px;border-radius:10px;font-size:11px}.badge-safe{background:#d4edda;color:#155724}.badge-critical{background:#f8d7da;color:#721c24}
        .btn{padding:10px 20px;border:none;border-radius:3px;cursor:pointer}.btn-primary{background:#007bff;color:#fff}
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5)}
        .modal-box{background:#fff;width:500px;margin:50px auto;padding:20px;border-radius:5px}
        .form-group{margin-bottom:15px}.form-group label{display:block;margin-bottom:5px}
        .form-group input,.form-group select,.form-group textarea{width:100%;padding:8px;border:1px solid #ddd;border-radius:3px}
        .error{color:red;font-size:12px;display:none}.loading{text-align:center;padding:30px}
        .toast{position:fixed;top:20px;right:20px;background:#28a745;color:#fff;padding:15px 20px;border-radius:5px;box-shadow:0 2px 5px rgba(0,0,0,.2);display:none;z-index:9999}
    </style>
</head>
<body>
    <div class="container">
        <h2>Dashboard Inventory Spare Part</h2>
        <button class="btn btn-primary" onclick="bukaModal()">+ Catat Penggunaan</button>
        <button class="btn btn-primary" onclick="exportExcel()" style="background:#28a745;margin-left:10px">Export Excel</button>
        <a href="/rekap" class="btn btn-primary" style="background:#6c757d;margin-left:10px;text-decoration:none">Rekap Penggunaan</a>
        
        <!-- Filter -->
        <div class="filter-box">
            <input type="text" id="cariText" placeholder="Cari Part Code atau Part Name...">
            <select id="filterKategori"><option value="">Semua Kategori</option></select>
            <select id="filterStatus">
                <option value="">Semua Status</option>
                <option value="safe">Aman</option>
                <option value="critical">Kritis</option>
            </select>
        </div>
        
        <div id="loading" class="loading" style="display:none;">Memuat data...</div>
        <div id="error" style="display:none; color:red; padding:10px;"></div>
        
        <table>
            <thead>
                <tr><th>Part Code</th><th>Part Name</th><th>Stock</th><th>Min Stock</th><th>Status</th></tr>
            </thead>
            <tbody id="tabelData"></tbody>
        </table>
        <div id="kosong" style="display:none; text-align:center; padding:20px;">Tidak ada data</div>
    </div>
    
    <!-- Toast Notification -->
    <div id="toast" class="toast"></div>
    
    <!-- Modal -->
    <div id="modal" class="modal">
        <div class="modal-box">
            <h3>Catat Penggunaan Spare Part</h3>
            <div id="sukses" style="display:none; background:#d4edda; padding:10px; margin-bottom:10px;">Berhasil!</div>
            <form id="formCatat">
                <div class="form-group">
                    <label>Mesin</label>
                    <select id="pilihMesin"></select>
                    <span class="error" id="errMesin">Pilih mesin</span>
                </div>
                <div class="form-group">
                    <label>Spare Part</label>
                    <select id="pilihPart"></select>
                    <span class="error" id="errPart">Pilih spare part</span>
                </div>
                <div class="form-group">
                    <label>Jumlah</label>
                    <input type="number" id="jumlah" min="1">
                    <span class="error" id="errJumlah">Harus lebih dari 0</span>
                </div>
                <div class="form-group">
                    <label>Catatan</label>
                    <textarea id="catatan"></textarea>
                    <span class="error" id="errCatatan">Isi catatan</span>
                </div>
                <div class="form-group">
                    <label>Dicatat Oleh</label>
                    <input type="text" id="oleh">
                    <span class="error" id="errOleh">Isi nama</span>
                </div>
                <button type="submit" class="btn btn-primary" id="btnSubmit">Simpan</button>
                <button type="button" class="btn" onclick="tutupModal()">Batal</button>
            </form>
        </div>
    </div>

    <script>
        // Fungsi debounce biar ga spam request
        var timer;
        function debounce(func, delay) {
            return function() {
                clearTimeout(timer);
                timer = setTimeout(func, delay);
            };
        }
        
        // Muat data spare parts
        function muatData() {
            $('#loading').show();
            $('#error').hide();
            
            $.ajax({
                url: '/api/spare-parts',
                type: 'GET',
                data: {
                    search: $('#cariText').val(),
                    category: $('#filterKategori').val(),
                    status: $('#filterStatus').val()
                },
                success: function(res) {
                    $('#loading').hide();
                    if (res.data && res.data.length > 0) {
                        tampilkanTabel(res.data);
                        $('#kosong').hide();
                    } else {
                        $('#tabelData').html('');
                        $('#kosong').show();
                    }
                },
                error: function() {
                    $('#loading').hide();
                    $('#error').html('Gagal memuat data. <button onclick="muatData()">Coba Lagi</button>').show();
                }
            });
        }
        
        // Tampilkan data ke tabel
        function tampilkanTabel(data) {
            var html = '';
            $.each(data, function(i, item) {
                var badge = item.status == 'critical' ? 'badge-critical' : 'badge-safe';
                var text = item.status == 'critical' ? 'KRITIS' : 'AMAN';
                html += '<tr><td>' + item.part_code + '</td><td>' + item.part_name + '</td>';
                html += '<td>' + item.current_stock + '</td><td>' + item.minimum_stock + '</td>';
                html += '<td><span class="badge ' + badge + '">' + text + '</span></td></tr>';
            });
            $('#tabelData').html(html);
        }
        
        // Buka modal
        function bukaModal() {
            $('#modal').show();
            $('#sukses').hide();
            // Load data untuk select
            $.get('/api/machines', function(res) {
                var opt = '<option value="">Pilih Mesin...</option>';
                $.each(res.data, function(i, m) {
                    opt += '<option value="'+m.id+'">'+m.machine_code+' - '+m.machine_name+'</option>';
                });
                $('#pilihMesin').html(opt);
            });
            $.get('/api/spare-parts', function(res) {
                var opt = '<option value="">Pilih Part...</option>';
                $.each(res.data, function(i, p) {
                    opt += '<option value="'+p.id+'">'+p.part_code+' - '+p.part_name+'</option>';
                });
                $('#pilihPart').html(opt);
            });
        }
        
        // Tutup modal
        function tutupModal() {
            $('#modal').hide();
            $('#formCatat')[0].reset();
            $('.error').hide();
            $('#sukses').hide();
        }
        
        // Validasi form
        function validasi() {
            var ok = true;
            $('.error').hide();
            if (!$('#pilihMesin').val()) { $('#errMesin').show(); ok = false; }
            if (!$('#pilihPart').val()) { $('#errPart').show(); ok = false; }
            if ($('#jumlah').val() < 1) { $('#errJumlah').show(); ok = false; }
            if (!$('#catatan').val()) { $('#errCatatan').show(); ok = false; }
            if (!$('#oleh').val()) { $('#errOleh').show(); ok = false; }
            return ok;
        }
        
        // Submit form
        $('#formCatat').submit(function(e) {
            e.preventDefault();
            if (!validasi()) return;
            
            $('#btnSubmit').prop('disabled', true).text('Menyimpan...');
            
            $.ajax({
                url: '/api/spare-parts/usage/record',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    machine_id: parseInt($('#pilihMesin').val()),
                    spare_part_id: parseInt($('#pilihPart').val()),
                    quantity_used: parseInt($('#jumlah').val()),
                    notes: $('#catatan').val(),
                    recorded_by: $('#oleh').val()
                }),
                success: function() {
                    $('#sukses').show();
                    $('#formCatat')[0].reset();
                    muatData(); // Refresh tabel
                    setTimeout(tutupModal, 1500);
                    $('#btnSubmit').prop('disabled', false).text('Simpan');
                },
                error: function(xhr) {
                    var msg = 'Gagal menyimpan';
                    if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    alert(msg);
                    $('#btnSubmit').prop('disabled', false).text('Simpan');
                }
            });
        });
        
        // Event filter dengan debounce
        $('#cariText').on('keyup', debounce(muatData, 500));
        $('#filterKategori, #filterStatus').on('change', muatData);
        
        // Export Excel
        function exportExcel(){
            var s=$('#cariText').val(),k=$('#filterKategori').val(),st=$('#filterStatus').val();
            window.location.href='/export-excel?search='+s+'&category='+k+'&status='+st;
        }
        
        // Toast notification
        function showToast(msg){
            $('#toast').text(msg).fadeIn();
            setTimeout(function(){$('#toast').fadeOut();},3000);
        }
        
        // Auto-refresh setiap 15 detik
        var autoRefresh;
        function startAutoRefresh(){
            autoRefresh=setInterval(function(){
                // Cek apakah user sedang fokus di input
                if(!$('#cariText').is(':focus')&&!$('#filterKategori').is(':focus')&&!$('#filterStatus').is(':focus')){
                    var currentData=$('#tabelData').html();
                    $.ajax({
                        url:'/api/spare-parts',
                        data:{search:$('#cariText').val(),category:$('#filterKategori').val(),status:$('#filterStatus').val()},
                        success:function(r){
                            var newHtml='';
                            if(r.data.length>0){
                                $.each(r.data,function(i,d){
                                    var b=d.status=='critical'?'badge-critical':'badge-safe';
                                    var t=d.status=='critical'?'Kritis':'Aman';
                                    newHtml+='<tr><td>'+d.part_code+'</td><td>'+d.part_name+'</td><td>'+d.current_stock+'</td><td>'+d.minimum_stock+'</td><td><span class="badge '+b+'">'+t+'</span></td></tr>';
                                });
                            }
                            if(newHtml!=currentData){
                                $('#tabelData').html(newHtml);
                                showToast('Data diperbarui');
                            }
                        }
                    });
                }
            },15000);
        }
        
        // Load awal
        $(document).ready(function() {
            muatData();
            startAutoRefresh(); // Mulai auto-refresh
            // Load kategori
            $.get('/api/categories', function(res) {
                var opt = '<option value="">Semua Kategori</option>';
                $.each(res.data, function(i, cat) {
                    opt += '<option value="'+cat+'">'+cat+'</option>';
                });
                $('#filterKategori').html(opt);
            });
        });
    </script>
</body>
</html>
