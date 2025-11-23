<?php
/**
 * Ambil semua m anggota
 */
$app->get("/m_anggota/index", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;
    $anggotaData = $db->select("*")->from("r_file")->where("reff_id", "=", $params['id'])->find();        

    if($anggotaData){
        $anggotaData = (object) array();
    }
    return successResponse($response, ["data" => $anggotaData]);
});

$app->get("/m_anggota/test", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db;    
    $poiData = $db->select("*")->from("poi")->findAll(); 
        
    return successResponse($response, ["data" => $poiData]);
});

$app->get("/m_anggota/test2", function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db2;    
    $poiData = $db->select("*")->from("ms_user")->findAll(); 
        
    return successResponse($response, ["data" => $poiData]);
});

$app->get('/m_anggota/get_data', function ($request, $response) {
    $params = $request->getParams();
    $db     = $this->db2;
    $anggotaData = $db->select("*")->from("m_anggota")->where("No_BA", "=", $params['nip'])->find();                

    if(!$anggotaData){
        $anggotaData = (object) array();
    }else{
        unset($anggotaData->Foto);
    }    

    return successResponse($response, $anggotaData);
    // return successResponse($response, ['name' => "test", 'no_ktp' => "123"]);
});