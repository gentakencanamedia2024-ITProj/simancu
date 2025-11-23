app.controller("munkerCtrl", function($scope, Data, $rootScope) {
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
     $scope.form.listDep = [];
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
        Data.get("m_unker/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(
                response.data.totalItems / limit
                );
        });
        $scope.isLoading = false;
    };

    Data.get("m_unker/listDepfilter").then(function (response) {
        $scope.listDepfilter = response.data;
    });

    $scope.getSO= function(){
        Data.get("m_unker/listSO").then(function (response) {
            $scope.listSO = response.data;
        });
    }
    $scope.getSO();

    $scope.listDepf = function(form){
        Data.get("m_unker/listDep", form).then(function(result){
            $scope.form.m_departemen_id = {};
            $scope.listDep = result.data;
        });
    }

    $scope.generate_kode = function(){
        Data.get("m_unker/generate_kode").then(function(result){
            $scope.form.kode = result.kode;
        });
    }

$scope.create = function(form) {
    $scope.is_edit = true;
    $scope.is_view = false;
    $scope.is_create = true;
    $scope.formtittle = "Form Tambah Data";
    $scope.generate_kode();
    $scope.form = {};
};
$scope.update = function(form) {
    $scope.is_edit = true;
    $scope.is_view = false;
    $scope.formtittle = "Edit Data : " + form.kode;
    $scope.form = form;
};
$scope.view = function(form) {
    $scope.is_edit = true;
    $scope.is_view = true;
    $scope.formtittle = "Lihat Data : " + form.kode;
    $scope.form = form;
};
$scope.save = function(form) {
    $scope.loading = true;
    Data.post("m_unker/save", form).then(function(result) {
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
        Data.post("m_unker/saveStatus", row).then(function(result) {
            $scope.displayed.splice($scope.displayed.indexOf(row), 1);
        });
    }
};
$scope.restore = function(row) {
    if (confirm("Apa anda yakin akan MERESTORE item ini ?")) {
        row.is_deleted = 0;
        Data.post("m_unker/saveStatus", row).then(function(result) {
            $scope.displayed.splice($scope.displayed.indexOf(row), 1);
        });
    }
};
$scope.delete = function(row) {
    if (confirm("Apa anda yakin akan MENGHAPUS item ini ?")) {
        Data.post("m_unker/delete", row).then(function(result) {
            $scope.displayed.splice($scope.displayed.indexOf(row), 1);
        });
    }
};
});
