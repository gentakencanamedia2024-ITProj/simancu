app.controller("lJobdesk", function($scope, Data, $rootScope) {
    var control_link = "l_jobdesk";
    $scope.form = {};
    $scope.form.tanggal = {
        // endDate: moment().add(1, 'M'),
        // startDate: moment()
    };
    Data.get('m_struktur_organisasi/getSelectBagian').then(function(response) {
        $scope.listBagian = response.data;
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

        var param = {
            export: is_export,
            print: is_print,
            nama_sub_bagian: $scope.form.sub_bagian != undefined ? $scope.form.sub_bagian.nama : '' ,
            nama_karyawan: $scope.form.karyawan != undefined ? $scope.form.karyawan.nama : '' ,
            karyawan_id: $scope.form.karyawan != undefined ? $scope.form.karyawan.id : '',
            sub_bagian_id: $scope.form.sub_bagian != undefined ? $scope.form.sub_bagian.id : ''
        };
        if (is_export == 0 && is_print == 0) {
            Data.get(control_link + '/laporan', param).then(function(response) {
                if (response.status_code == 200) {
                    $scope.data = response.data;
                    $scope.tampilkan = true;
                } else {
                    $scope.tampilkan = false;
                }
            });
        } else {
            Data.get('site/base_url').then(function(response) {
                window.open(response.data.base_url + "api/l_jobdesk/laporan?" + $.param(param), "_blank");
            });
        }
    };
});