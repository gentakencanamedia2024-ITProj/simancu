app.controller("lSisacuti", function($scope, Data, $rootScope) {
    

    $scope.reset = function(){
        $scope.form = {};
        $scope.form.allPeriode = true;
        $scope.form.tahun = new Date();
        $scope.tampilkan = false;
        $scope.form.periode ={
            startDate : new Date(),
            endDate : new Date()
        };
    }
    $scope.reset();
    $scope.default = function(){
        $scope.tampilkan = false;   
    }

    Data.get('m_struktur_organisasi/getSelectBagian').then(function(response) {
        $scope.listBagian = response.data;
    });
    Data.get('l_sisacuti/getSelectCuti').then(function(response) {
        $scope.listCuti = response.data;
    });
    $scope.cariKaryawan = function(search) {
        var data = {
            val: search
        };
        if (search != undefined && search.length >= 3) {
            Data.get("t_mutasi_karyawan/listKaryawan", data).then(function(response) {
                $scope.listKaryawan = response.data;
            });
        }
    }
    /**
     * Ambil laporan dari server
     */
    $scope.view = function(is_export, is_print) {
        $scope.startDate= moment($scope.form.periode.startDate).format('DD-MM-YYYY');
        $scope.endDate= moment($scope.form.periode.endDate).format('DD-MM-YYYY');
        
        var param = {
            export: is_export,
            print: is_print,
            allPeriode : $scope.form.allPeriode,
            startDate : moment($scope.form.periode.startDate).format('YYYY-MM-DD'),
            endDate : moment($scope.form.periode.endDate).format('YYYY-MM-DD'),
            // bulan :  moment($scope.form.tahun).format('MM'),
            // tahun : moment($scope.form.tahun).format('YYYY'),
            nama_sub_bagian: $scope.form.sub_bagian != undefined ? $scope.form.sub_bagian.nama : '' ,            
            nama_cuti: $scope.form.nama_cuti != undefined ? $scope.form.nama_cuti.id : '' ,
            nama_karyawan: $scope.form.karyawan != undefined ? $scope.form.karyawan.nama : '' ,
            karyawan_id: $scope.form.karyawan != undefined ? $scope.form.karyawan.id : '',
            tipe_ijin: $scope.form.tipe_ijin != undefined ? $scope.form.tipe_ijin : '',
            sub_bagian_id: $scope.form.sub_bagian != undefined ? $scope.form.sub_bagian.id : ''
        };
        if (is_export == 0 && is_print == 0) {
            Data.get('l_sisacuti/laporan', param).then(function(response) {
                if (response.status_code == 200) {
                    $scope.data = response.data;
                    $scope.tampilkan = true;
                } else {
                    $scope.tampilkan = false;
                }
            });
        } else {
            Data.get('site/base_url').then(function(response) {
                window.open(response.data.base_url + "api/l_sisacuti/laporan?" + $.param(param), "_blank");
            });
        }
    };
});