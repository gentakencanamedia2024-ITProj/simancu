app.controller("mCutiCtrl", function($scope, Data, $rootScope) {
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
        Data.get("m_cuti/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(response.data.totalItems / limit);
        });
        $scope.isLoading = false;
    };
    $scope.create = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_create = true;
        $scope.formtittle = "Form Tambah Data";
        $scope.form = {};
        $scope.form.type = 'reguler';
        $scope.form.tgl_aktif = new Date();
        $scope.form.tgl_nonaktif = new Date(moment().add(1, 'Y'));

    };
    $scope.update = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.formtittle = "Edit Data : " + form.nama;
        form.tgl_aktif = new Date(form.tgl_aktif);
        form.tgl_nonaktif = new Date(form.tgl_nonaktif);
        $scope.form = form;
    };
    $scope.copy = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.formtittle = "Copy Data : " + form.nama;
        form.tgl_aktif = new Date(form.tgl_aktif);
        form.tgl_nonaktif = new Date(form.tgl_nonaktif);
        form.id = null;
        $scope.form = form;
    };
    $scope.view = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.formtittle = "Lihat Data : " + form.nama;
        form.tgl_aktif = new Date(form.tgl_aktif);
        form.tgl_nonaktif = new Date(form.tgl_nonaktif);
        $scope.form = form;
    };
    $scope.save = function(form) {
        form.tgl_aktif = moment(form.tgl_aktif).format('YYYY-MM-DD');
        form.tgl_nonaktif = moment(form.tgl_nonaktif).format('YYYY-MM-DD');
        $scope.loading = true;
        Data.post("m_cuti/save", form).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.cancel();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
                form.tgl_aktif = new Date(form.tgl_aktif);
                form.tgl_nonaktif = new Date(form.tgl_nonaktif);
            }
            $scope.loading = false;
        });
    };
    $scope.cancel = function() {
        $scope.is_edit = false;
        $scope.is_view = false;
        $scope.is_create = false;
        $scope.callServer(tableStateRef);
    };
    $scope.trash = function(row) {
        if (confirm("Apa anda yakin akan MENGHAPUS item ini ?")) {
            row.is_deleted = 1;
            Data.post("m_cuti/saveStatus", row).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dinonaktifkan", "success");
                    $scope.displayed.splice($scope.displayed.indexOf(row), 1);
                    $scope.cancel();
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
                    $scope.cancel();
                }
            });
        }
    };
    $scope.restore = function(row) {
        if (confirm("Apa anda yakin akan MERESTORE item ini ?")) {
            row.is_deleted = 0;
            Data.post("m_cuti/saveStatus", row).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil direstore", "success");
                    $scope.displayed.splice($scope.displayed.indexOf(row), 1);
                    $scope.cancel();
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
                    $scope.cancel();
                }
            });
        }
    };
    $scope.delete = function(row) {
        if (confirm("Apa anda yakin akan MENGHAPUS item ini ?")) {
            Data.post("m_cuti/delete", row).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus permanen", "success");
                    $scope.displayed.splice($scope.displayed.indexOf(row), 1);
                    $scope.cancel();
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors), "error");
                    $scope.cancel();
                }
            });
        }
    };
});