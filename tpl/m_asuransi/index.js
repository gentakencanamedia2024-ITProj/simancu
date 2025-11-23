app.controller("masuransiCtrl", function($scope, Data, $rootScope) {
    /**
     * Inialisasi
     */
    var tableStateRef;
    var control_link = "m_asuransi";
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
        Data.get("m_asuransi/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(
                response.data.totalItems / limit
            );
        });
        $scope.isLoading = false;
    };

    $scope.addDetail = function () {
        var val = $scope.detManfaat.length;
        var newKet = {
            keterangan: '',
        };
        $scope.detManfaat.push(newKet);
    };
    $scope.removeRow = function (paramindex, id) {
        if (id > 0) {
            if (confirm("Apa anda yakin akan MENGHAPUS PERMANENT item ini ?")) {
                Data.delete('m_asuransi/deleteDetail/' + id).then(function (result) {
                    if (result.status_code == 200) {
                        $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                        $scope.detManfaat.splice(paramindex, 1);
                    } else {
                        $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                    }
                    $scope.loading = false;
                });
            }
        } else {
            var comArr = eval($scope.detManfaat);
            if (comArr.length > 1) {
                $scope.detManfaat.splice(paramindex, 1);
            } else {
                alert("Something gone wrong");
            }
        }
    };

    $scope.create = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_create = true;
        $scope.formtittle = "Form Tambah Data";
        $scope.form = {};
        $scope.detManfaat = [
            {
                keterangan: "",
            }
        ];
    };
    $scope.update = function(form) {
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.formtittle = "Edit Data : " + form.nama;
        $scope.form = form;
        $scope.detManfaat = [
            {
                keterangan: "",
            }
        ];
        Data.post(control_link + '/detailMan', form).then(function(result) {
            $scope.detManfaat = [];
            angular.forEach(result.data.manfaat, function(val, key) {
                $scope.detManfaat[key] = val;
            });
        });
    };
    $scope.view = function(form) {
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.formtittle = "Lihat Data : " + form.nama;
        $scope.form = form;
        $scope.detManfaat = [
            {
                keterangan: "",
            }
        ];
        Data.post(control_link + '/detailMan', form).then(function(result) {
            $scope.detManfaat = [];
            angular.forEach(result.data.manfaat, function(val, key) {
                $scope.detManfaat[key] = val;
            });
        });
    };
    $scope.save = function(form, detManfaat) {
        $scope.loading = true;
        var data = {
            form: form,
            detManfaat: detManfaat,
        }
        Data.post("m_asuransi/save", data).then(function(result) {
            if (result.status_code == 200) {
                $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                $scope.cancel();
            } else {
                $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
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
            Data.post("m_asuransi/saveStatus", row).then(function(result) {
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
            Data.post("m_asuransi/saveStatus", row).then(function(result) {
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
            Data.post("m_asuransi/delete", row).then(function(result) {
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
