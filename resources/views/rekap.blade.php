<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Rekap Penggunaan Per Mesin</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body{font-family:Arial;padding:20px;background:#f5f5f5}
        .container{max-width:1200px;margin:0 auto;background:#fff;padding:30px;border-radius:5px}
        .filter{margin:20px 0;display:flex;gap:10px}
        .filter select,.filter input{padding:8px;border:1px solid #ddd;border-radius:3px}
        table{width:100%;border-collapse:collapse;margin-top:20px}
        th,td{padding:10px;text-align:left;border-bottom:1px solid #ddd}
        th{background:#f8f9fa}
        .btn{padding:10px 20px;border:none;border-radius:3px;cursor:pointer;background:#007bff;color:#fff}
    </style>
</head>
<body>
    <div class="container">
        <h2>Rekap Penggunaan Spare Part Per Mesin</h2>
        <a href="/" class="btn" style="text-decoration:none">Kembali ke Dashboard</a>
        
        <div class="filter">
            <select id="pilihMesin">
                <option value="">Semua Mesin</option>
            </select>
            <input type="date" id="dariTgl">
            <input type="date" id="sampaiTgl">
            <button class="btn" onclick="muatRekap()">Filter</button>
        </div>
        
        <table>
            <thead>
                <tr><th>Tanggal</th><th>Mesin</th><th>Part Code</th><th>Part Name</th><th>Qty</th><th>Notes</th><th>Oleh</th></tr>
            </thead>
            <tbody id="tabelRekap"></tbody>
        </table>
        <div id="kosong" style="display:none;text-align:center;padding:20px">Tidak ada data</div>
    </div>
    
    <script>
        function muatRekap(){
            var m=$('#pilihMesin').val(),d=$('#dariTgl').val(),s=$('#sampaiTgl').val();
            $.get('/api/rekap-penggunaan',{machine_id:m,start_date:d,end_date:s},function(r){
                if(r.data.length>0){
                    var h='';
                    $.each(r.data,function(i,x){
                        h+='<tr><td>'+x.usage_date+'</td><td>'+x.machine_code+' - '+x.machine_name+'</td><td>'+x.part_code+'</td><td>'+x.part_name+'</td><td>'+x.quantity_used+'</td><td>'+x.notes+'</td><td>'+x.recorded_by+'</td></tr>';
                    });
                    $('#tabelRekap').html(h);$('#kosong').hide();
                }else{$('#tabelRekap').html('');$('#kosong').show();}
            });
        }
        
        $(function(){
            muatRekap();
            $.get('/api/machines',function(r){
                var o='<option value="">Semua Mesin</option>';
                $.each(r.data,function(i,m){o+='<option value="'+m.id+'">'+m.machine_code+' - '+m.machine_name+'</option>';});
                $('#pilihMesin').html(o);
            });
        });
    </script>
</body>
</html>
