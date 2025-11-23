app.controller("tapproveijinCtrl", function($scope, Data, $rootScope) {
    /**
     * Inialisasi
     */
    var tableStateRef;
    $scope.formtittle = "";
    $scope.displayed = [];
    $scope.form = {};
    $scope.is_edit = false;
    $scope.is_view = false;
    $scope.is_create = false;
    $scope.loading = false;
    $scope.form.periode = {
        startDate: moment(),
        endDate: moment().add(1, 'day')
    };
    $rootScope.dateRangeOptionsCustom = {
            locale: {
                format: "DD-MM-YYYY",
                separator: " s/d "
            }
    };
    /**
     * End inialisasi
     */
    $scope.callServer = function callServer(tableState) {
        tableStateRef = tableState;
        $scope.isLoading = true;
        var offset = tableState.pagination.start || 0;
        var limit = tableState.pagination.number || 10;
        var param = {
            offset: offset,
            limit: limit
        };
        if (tableState.sort.predicate) {
            param["sort"] = tableState.sort.predicate;
            param["order"] = tableState.sort.reverse;
        }
        if (tableState.search.predicateObject) {
            param["filter"] = tableState.search.predicateObject;
        }
        Data.get("t_approval_ijin/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(response.data.totalItems / limit);
        });
        $scope.isLoading = false;
    };
    Data.get('m_struktur_organisasi/getSelectBagian').then(function(response) {
        $scope.listBagian = response.data;
    });
    Data.get('t_ijin/getJabatan').then(function(response) {
        $scope.listJabatan = response.data;
    });
    $scope.view = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.is_approve = false;
        $scope.formtittle = "Lihat Data : " + form.nama_karyawan;
        $scope.form = form;
        $scope.form.periode = {
            endDate: new Date(form.tgl_selesai),
            startDate: new Date(form.tgl_mulai),
        };
        if ($scope.form.is_cuti == "1") {
            $scope.getCuti();
        }
    };

    $scope.tampil_approve = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.is_approve = true;
        $scope.formtittle = "Lihat Data : " + form.nama_karyawan;
        $scope.form = form;
        $scope.form.periode = {
            endDate: new Date(form.tgl_selesai),
            startDate: new Date(form.tgl_mulai),
        };
        $rootScope.dateRangeOptionsCustom = {
            locale: {
                format: "DD-MM-YYYY",
                separator: " s/d "
            },
            minDate: form.minDate,
            maxDate: form.maxDate
        };
        if ($scope.form.is_cuti == "1") {
            $scope.getCuti();
        }
    };


    $scope.cancel = function() {
        $scope.is_edit = false;
        $scope.is_view = false;
        $scope.is_create = false;
        $scope.callServer(tableStateRef);
    };
    // fungsi cek all
    $scope.checkAll = function(checkValue) {
        angular.forEach($scope.displayed, function(val, key) {
            $scope.displayed[key].check = checkValue;
        });
    }

    $scope.action_approve = function(form){
        form.status = 'approve';
        form.tgl = {};
        form.tgl.startDate = moment($scope.form.periode.startDate).format('YYYY-MM-DD');
        form.tgl.endDate = moment($scope.form.periode.endDate).format('YYYY-MM-DD');
        Swal.fire({
                title: "Peringatan ! ",
                text: "Apakah Anda Yakin Menyetujui Perizinan Ini",
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#09d42c",
                confirmButtonText: "Iya, Setuju",
                cancelButtonText: "Tidak",
            }).then((result) => {
                if (result.value) {
                    Data.post('t_approval_ijin/ganti_status', form).then(function(result) {
                        if (result.status_code == 200) {
                            
                            $scope.cancel();
                            $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                        } else {
                            
                            $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
                        }
                    });
                }
        });
    }
    $scope.action_reject = function(form){
        Swal.fire({
                input: 'textarea',
                inputPlaceholder: 'Alasan Reject ...',
                inputAttributes: {
                    'aria-label': 'Alasan'
                },
                showCancelButton: true,
                inputValidator: (value) => {
                    if (!value) {
                        return 'Alasan Harus Diisi'
                    }
                }
            }).then((result) => {
                if (result.value) {
                    form.alasan = result.value; 
                    form.status = 'reject';
                    Data.post('t_approval_ijin/ganti_status', form).then(function(result) {
                        if (result.status_code == 200) {
                            $scope.selectThis = false;
                            $scope.callServer(tableStateRef);
                            $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                        } else {
                            $scope.selectThis = false;
                            $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
                        }
                    });
                }
            });
    }

    $scope.getCuti= function(){

        Data.get("t_ijin/listCut",{karyawan_id:$scope.form.karyawan.id}).then(function (response) {
            $scope.listCut = response.data;
            angular.forEach($scope.listCut, function(val, key) {
                if (val.id == $scope.form.m_cuti_id.id) {
                    $scope.form.m_cuti_id = $scope.listCut[key]; 
                }
            });
        });
     
    }

});