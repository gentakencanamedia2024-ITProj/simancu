<?php
function getJenjang($cari = null){
     $array_sd = array();
    $array_sd[] = 'Sekolah Dasar';
    $array_sd[] = 'Madrasah Ibtidaiyah';
    $array_sd[] = 'Home Schooling';
    $array_sd[] = 'Paket A';
    $array_sltp[] = 'Sekolah Menengah Pertama';
    $array_sltp[] = 'Madrasah Tsanawiyah';
    $array_sltp[] = 'Home Schooling';
    $array_sltp[] = 'Paket B';
    $array_sltpa[] = 'Sekolah Menengah Akhir';
    $array_sltpa[] = 'Sekolah Menengah Kejuruan';
    $array_sltpa[] = 'Madrasah Aliyah';
    $array_sltpa[] = 'Home Schooling';
    $array_sltpa[] = 'Paket C';
    $array_pertinggi[] = 'D1';
    $array_pertinggi[] = 'D2';
    $array_pertinggi[] = 'D3';
    $array_pertinggi[] = 'D4';
    $array_pertinggi[] = 'S1';
    $array_pertinggi[] = 'S2';
    $array_pertinggi[] = 'S3';

    $model = [
        '0'         => [ 'id' => '1', 'nama' => 'SD', 'detail' => $array_sd],
        '1'         => [ 'id' => '2', 'nama' => 'SLTP', 'detail' => $array_sltp],
        '2'         => [ 'id' => '3', 'nama' => 'SLTA', 'detail' => $array_sltpa],
        '3'         => [ 'id' => '4', 'nama' => 'Perguruan Tinggi', 'detail' => $array_pertinggi],
    ];

    if (isset($cari) && !empty($cari)) {
        $arr_cari = [];
        foreach ($model as $key => $value) {
            if ($value["nama"]!=$cari) {
                unset($model[$key]);
            }else{
                $arr_cari["id"] = $value["id"];
                $arr_cari["nama"] = $value["nama"];
                $arr_cari["detail"] = $value["detail"];
            }
        }
        return $arr_cari;
    }else{
        return $model;
    }

}

function generate_kode($unix, $order_number, $digit = 5)
{
    $unix_number = (($order_number == null) ? 1 : intval(substr($order_number, -$digit)) + 1);
    $unix_number = str_pad($unix_number, $digit, '0', STR_PAD_LEFT);
    return $unix . $unix_number;
}
function generate_kodeso()
{
    $config  = config('DB');
    $db      = new Cahkampung\Landadb($config['db']);
    $cekKode = $db->select("kode")
        ->from("m_so")
        ->orderBy("kode DESC")
        ->find();
    if ($cekKode) {
        $kode_terakhir = $cekKode->kode;
    } else {
        $kode_terakhir = 0;
    }
    $tipe      = 'SO';
    $kode_item = (substr($kode_terakhir, -4) + 1);
    $kode      = substr('0000' . $kode_item, strlen($kode_item));
    $kode      = $tipe . $kode;
    return $kode;
}
function generate_kodedep()
{
    $config  = config('DB');
    $db      = new Cahkampung\Landadb($config['db']);
    $cekKode = $db->select("kode")
        ->from("m_departemen")
        ->orderBy("kode DESC")
        ->find();
    if ($cekKode) {
        $kode_terakhir = $cekKode->kode;
    } else {
        $kode_terakhir = 0;
    }
    $tipe      = 'DEP';
    $kode_item = (substr($kode_terakhir, -4) + 1);
    $kode      = substr('0000' . $kode_item, strlen($kode_item));
    $kode      = $tipe . $kode;
    return $kode;
}
function generate_kodeuk()
{
    $config  = config('DB');
    $db      = new Cahkampung\Landadb($config['db']);
    $cekKode = $db->select("kode")
        ->from("m_unker")
        ->orderBy("kode DESC")
        ->find();
    if ($cekKode) {
        $kode_terakhir = $cekKode->kode;
    } else {
        $kode_terakhir = 0;
    }
    $tipe      = 'UNK';
    $kode_item = (substr($kode_terakhir, -4) + 1);
    $kode      = substr('0000' . $kode_item, strlen($kode_item));
    $kode      = $tipe . $kode;
    return $kode;
}
function getDataByID($db_source, $table_name, $field, $id = null)
{
    $db_source->select("*")->from("$table_name");
    if ($id != null) {
        $db_source->where("id", "=", $id);
    }
    $models = $db_source->findAll();

    if (empty($models)) {
        return [];
    }

    $result = [];
    foreach ($models as $key => $value) {
        $data                  = (array) $value;
        $result[$data[$field]] = $data;
    }

    return $result;
}

function getAllSo()
{
    $config = config('DB');
    $db     = new Cahkampung\Landadb($config['db']);
    //get all so
    $db->select("id,nama,parent_id")
        ->from("m_so")
        ->where("is_deleted", "=", 0);
    $allso = $db->findAll();
    return $allso;
}

function buildTreeV2($elements = [], $parentId = 0)
{
    $branch    = array();
    $set_array = [];
    $children  = [];

    foreach ($elements as $key => $value) {
        if ($value->parent_id > 0) {
            $arr_children[$value->parent_id][] = $value;
        }
    }

    foreach ($elements as $element) {
        if ($element->parent_id == $parentId) {
            $children                = buildTreeV2($elements, $element->id);
            $set_array[$element->id] = (int) $element->id;
            if ($children) {
                $element->children = $children;
                if (is_array($children)) {
                    foreach ($children as $key => $value) {
                        if (isset($value->id)) {
                            $set_array[$value->id] = (int) $value->id;
                        }else{
                            $set_array[$value] = (int) $value;
                        }
                    }
                } else {
                    $set_array[$children->id] = (int) $children->id;
                }
            } else {
                if (isset($arr_children[$element->id])) {
                    $set_array[$arr_children[$element->id][0]->id] = (int) $arr_children[$element->id][0]->id;
                }
            }
            $branch[$element->id] = $element;
        }
    }
    if ($parentId > 0) {
        $set_array[$parentId] = (int) $parentId;
    }
    return $set_array;
}


function print_die($data){
    echo json_encode($data); 
    die();
}

function getBulanIndo($index){
    $bulan = array (
        '01' =>   'Januari',
        '02' =>'Februari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember'
    );
    
    return $bulan[$index];
}

function strukturChart($arr){
    $arr_children = []; $arr_data = [];
    foreach ($arr as $key => $value) {
        if (!isset($arr_children[$value->id])) {
            // $value->children = [];
            $arr_children[$value->id] = [];
        }
        if (isset($value->children)) {
            foreach ($value->children as $k => $v) {
                $arr_children[$value->id][] = $v; 
            }
            strukturChart($value->children);
            $value->children = $arr_children[$value->id]; 
        }
        $arr_data[$value->id] = $value;
    }
    return $arr_data;
}

function generateSo($elements, $parentId = 0) {
    $branch = array();
    foreach ($elements as $element) {
        if ($element->parent_id == $parentId) {
            $children = generateSo($elements, $element->id);
            if ($children) {
                $element->children = $children;
            }
            $branch[$element->id] = $element;
        }
    }
    return $branch;
}

function sendBlastMail($subjek,$nama_penerima,$email_penerima, $content) {

 
        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->SMTPDebug = 0;

        $mail->Host = 'mail.cusawiran.org';
        $mail->SMTPAuth = true;
        $mail->Username = "sdm@cusawiran.org";
        $mail->Password = "swr4359313";
        /*$mail->Username = $getEmail->email_smtp;
        $mail->Password = $getEmail->password_smtp;*/
        $mail->SMTPSecure = '';
        $mail->Port = 587;

        $mail->setFrom('info@landa.co.id', "Cu Sawiran");
        $mail->addAddress($email_penerima, "$nama_penerima");
        // foreach ($email_penerima as $key => $value) {
        // $mail->addAddress($value);
        // }

        $mail->isHTML(true);

        $mail->Subject = $subjek;
        $mail->Body = $content;

        if (!$mail->send()) {
            return [
               'status' => false,
               'error'  => $mail->ErrorInfo,
            ];
        } else {
            return [
                'status' => true,
            ];
        }
 
}

function sendBlastMail2($subjek,$nama_penerima,$email_penerima, $content) {

 
        $mail = new PHPMailer();
        $mail->isSMTP();
        $mail->SMTPDebug = 1;

        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = "app.sawiran@gmail.com";
        $mail->Password = "swr4359313";
        /*$mail->Username = $getEmail->email_smtp;
        $mail->Password = $getEmail->password_smtp;*/
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('info@landa.co.id', "Cu Sawiran");
        $mail->addAddress($email_penerima, "$nama_penerima");
        // foreach ($email_penerima as $key => $value) {
        // $mail->addAddress($value);
        // }

        $mail->isHTML(true);

        $mail->Subject = $subjek;
        $mail->Body = $content;

        if (!$mail->send()) {
            return [
               'status' => false,
               'error'  => $mail->ErrorInfo,
            ];
        } else {
            return [
                'status' => true,
            ];
        }
 
}
