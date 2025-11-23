app.controller("karyawanCtrl", function ($scope, Data, $rootScope, $uibModal, FileUploader, Upload) {
    /**
     * Inialisasi
     */
    var tableStateRef;
    var control_link = "m_karyawan";
    $scope.formtittle = "";
    $scope.displayed = [];
    $scope.form = {};
    $scope.is_riwayat = false;
    $scope.is_edit = false;
    $scope.is_view = false;
    $scope.is_create = false;
    $scope.loading = false;
    $scope.is_riwayat = false;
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
        Data.get("m_karyawan/index", param).then(function(response) {
            $scope.displayed = response.data.list;
            tableState.pagination.numberOfPages = Math.ceil(
                response.data.totalItems / limit
            );
        });
        $scope.isLoading = false;
    };

    Data.get("m_karyawan/listTTL").then(function (response) {
        $scope.listTTL = response.data;
    });

    Data.get("m_karyawan/listaksesLogin").then(function (response) {
        $scope.listaksesLogin = response.data;
    });

    Data.get("m_karyawan/listProvinsi").then(function (response) {
        $scope.listProvinsi = response.data;
    });

    $scope.listKabktp = function(form){
      Data.get("m_karyawan/listKab", form).then(function(result){
        $scope.listKab = result.data;
      });
    }

    $scope.listKecktp = function(form){
      Data.get("m_karyawan/listKec", form).then(function(result){
        $scope.listKec = result.data;
      });
    }

    $scope.listKabdomf = function(form){
      Data.get("m_karyawan/listKab", form).then(function(result){
        $scope.listKabdom = result.data;
      });
    }

    $scope.listKecdomf = function(form){
      Data.get("m_karyawan/listKec", form).then(function(result){
        $scope.listKecdom = result.data;
      });
    }
    $scope.getPtkp = function() {
        Data.get('m_karyawan/ptkp').then(function(response) {
            $scope.listptkp = response.data;
        });
    };
    $scope.getPtkp();
    /**import*/
    $scope.uploadFiles = function (file, errFiles) {
        $scope.f = file;
        $scope.errFile = errFiles && errFiles[0];
        if (file) {
            Data.get('site/base_url').then(function (data) {
                file.upload = Upload.upload({
                    url: 'api/' + 'm_karyawan/import',
                    data: {
                        file: file
                    }
                });
                
                file.upload.then(function (response) {
                    var data = response.data;
                    if (data.status_code == 200) {
                        $rootScope.alert("Berhasil", "Data berhasil disimpan", "success");
                        $scope.cancel();                      
                    } else {
                        $rootScope.alert("Terjadi Kesalahan", setErrorMessage(response.errors), "error");
                        $scope.cancel();       
                    }
                });
            });
            $scope.isLoading = true;
        } else {
            $rootScope.alert("Terjadi Kesalahan", setErrorMessage(response.errors), "error");
            $scope.cancel();       
        }
        $scope.isLoading = true;
    };
    $scope.resetalamat = function(form) {
        $scope.form.keterangan = '';
        $scope.form.provinsi_ktp_id = '';
        $scope.form.kabupatenkota_ktp_id = '';
        $scope.form.kecamatan_ktp_id = '';
        $scope.form.alamat_ktp = '';
        $scope.form.kode_pos_ktp = '';
        $scope.form.is_sama = '';
        $scope.form.provinsi_domisili_id = '';
        $scope.form.kabupatenkota_domisili_id = '';
        $scope.form.kecamatan_domisili_id = '';
        $scope.form.alamat_domisili = '';
        $scope.form.kode_pos_domisili = '';
    }

    $scope.copy = function(check) {
        if (check == true) {
          $scope.form.provinsi_domisili_id = $scope.form.provinsi_ktp_id;
          $scope.form.kabupatenkota_domisili_id = $scope.form.kabupatenkota_ktp_id;
          $scope.form.kecamatan_domisili_id = $scope.form.kecamatan_ktp_id;
          $scope.form.alamat_domisili = $scope.form.alamat_ktp;
          $scope.form.kode_pos_domisili = $scope.form.kode_pos_ktp;
          $scope.form.provinsi_domisili = $scope.form.provinsi_ktp;
          $scope.form.kabupatenkota_domisili = $scope.form.kabupatenkota_ktp;
          $scope.form.kecamatan_domisili = $scope.form.kecamatan_ktp;
        } else {
          $scope.form.provinsi_domisili_id = '';
          $scope.form.kecamatan_domisili_id = '';
          $scope.form.kabupatenkota_domisili_id = '';
          $scope.form.alamat_domisili = '';
          $scope.form.kode_pos_domisili = '';
          $scope.form.provinsi_domisili = '';
          $scope.form.kecamatan_domisili = '';
          $scope.form.kabupatenkota_domisili = '';
        }

    };

    $scope.cekKodeUnik = function(form, init) {
        if (init == 'nik') {
          nama = 'NIK';
          data = {
            nik: form.nik,
            id: form.id
          };
        } else if (init == 'nip') {
          nama = 'NIP';
          data = {
            nip: form.nip,
            id: form.id
          };
        } else if (init == 'username') {
          nama = 'Username';
          data = {
            username: form.username,
            id: form.id
          };
        }

        Data.post(control_link + '/cek_kode_unik', data).then(function(response) {
          if (response.status_code == 200) {
            $rootScope.alert("Berhasil", nama + " Bisa Digunakan", "success");
            // toaster.pop('success', "Berhasil", nama + " Dapat Digunakan");
          } else {
            $rootScope.alert("Terjadi Kesalahan", setErrorMessage(response.errors) ,"error");
          }
        });
    }

    $scope.create = function(form) {
        $scope.is_riwayat = false;
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.is_create = true;
        $scope.formtittle = "Form Tambah Data";
        $scope.form = {};
        $scope.form.kewarganegaraan = 'WNI';
    };
    $scope.update = function(form) {
        console.log(form);
        $scope.is_riwayat = true;
        $scope.is_edit = true;
        $scope.is_view = false;
        $scope.formtittle = "Edit Data : " + form.nama;
        $scope.form = form;
        $scope.form.tgl_mulai_kerja = new Date(form.tgl_mulai_kerja) ? new Date(form.tgl_mulai_kerja) : '';
        $scope.form.tgl_lahir = new Date(form.tgl_lahir) ? new Date(form.tgl_lahir) : '';
        $scope.cek_pelatihan(form.id);
        $scope.r_pendidikanf(form.id);
        $scope.r_keluargaf(form.id);
        $scope.r_diklatf(form.id);
        $scope.r_hukumanf(form.id);
        $scope.r_jabatanf(form.id);
        $scope.r_filef(form.id);
        $scope.r_asuransif(form.id);
        $scope.r_penghargaanf(form.id);
        $scope.r_pengembangandirif(form.id);
        var data = {
            id: form.r_jabatan_id,
        }
        Data.get("m_karyawan/ceklistKaryawan", data).then(function (response) {
            $scope.is_riwayat = true;
            if (response.data != null) {
                $scope.riwayat = response.data;
                $scope.riwayat.tgl_mulai = new Date(response.data.tgl_mulai);
            } else {
                $scope.riwayat = {};
            }                
        });
    };
    $scope.view = function(form) {
        $scope.is_riwayat = true;
        $scope.is_edit = true;
        $scope.is_view = true;
        $scope.formtittle = "Lihat Data : " + form.nama;
        $scope.form = form;
        $scope.form.tgl_mulai_kerja = form.tgl_mulai_kerja ? new Date(form.tgl_mulai_kerja) : '';
        $scope.form.tgl_lahir = form.tgl_lahir ? new Date(form.tgl_lahir) : '';
        $scope.cek_pelatihan(form.id);
        $scope.r_pendidikanf(form.id);
        $scope.r_keluargaf(form.id);
        $scope.r_diklatf(form.id);
        $scope.r_hukumanf(form.id);
        $scope.r_jabatanf(form.id);
        $scope.r_filef(form.id);
        $scope.r_asuransif(form.id);
        $scope.r_penghargaanf(form.id);
        $scope.r_pengembangandirif(form.id);
        var data = {
            id: form.r_jabatan_id,
        }
        Data.get("m_karyawan/ceklistKaryawan", data).then(function (response) {
            $scope.is_riwayat = true;
            if (response.data != null) {
                $scope.riwayat = response.data;
                $scope.riwayat.tgl_mulai = new Date(response.data.tgl_mulai);
            } else {
                $scope.riwayat = {};
            }                
        });
    };
    $scope.save = function(form) {
        $scope.loading = true;
        form.tgl_lahir = moment(form.tgl_lahir).format('YYYY-MM-DD');
        form.tgl_mulai_kerja = moment(form.tgl_mulai_kerja).format('YYYY-MM-DD');
        Data.post("m_karyawan/save_anggota_new", form).then(function(result) {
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
            Data.post("m_karyawan/saveStatus", row).then(function(result) {
                $scope.displayed.splice($scope.displayed.indexOf(row), 1);
            });
        }
    };
    $scope.restore = function(row) {
        if (confirm("Apa anda yakin akan MERESTORE item ini ?")) {
            row.is_deleted = 0;
            Data.post("m_karyawan/saveStatus", row).then(function(result) {
                $scope.displayed.splice($scope.displayed.indexOf(row), 1);
            });
        }
    };
    $scope.delete = function(row) {
        if (confirm("Apa anda yakin akan MENGHAPUS item ini ?")) {
            Data.post("m_karyawan/delete", row).then(function(result) {
                $scope.displayed.splice($scope.displayed.indexOf(row), 1);
            });
        }
    };

    $scope.cek_pelatihan = function(id){
        Data.get("m_karyawan/cekBelumPelatihan", {id:id}).then(function(result) {
            if (result.data.jumlah>0) {
                var modalInstance = $uibModal.open({
                    ariaLabelledBy: 'modal-title',
                    ariaDescribedBy: 'modal-body',
                    templateUrl: 'tpl/m_karyawan/modal/modalCekPelatihan.html',
                    controller: 'rModalCekPelatihan',
                    size: 'md',
                    backdrop: 'static',
                    resolve: {
                        items: function() {
                            return result.data.data;
                        }
                    }
                });
                modalInstance.result.then(function(result) {

                }, function() {});
            }
        });
    }
    /**
     * Ambil laporan dari server
     */
    // $scope.datakaryawan = function(is_export, is_print, form) {

    //     var param = {
    //         export: is_export,
    //         print: is_print,
    //         form: form,
    //     };
    //     Data.get('site/base_url').then(function(response) {
    //         window.open(response.data.base_url + "api/m_karyawan/datakaryawan?" + $.param(param), "_blank");
    //     });
    // };

    $scope.datakaryawan = function(is_export, is_print, form) {

        var param = {            
            nip: form.nip,
        };
        Data.get('m_anggota/get_data', param).then(function(response) {
            $scope.form.nama = response.data.Nama;
            $scope.form.tempat_lahir_id = response.data.Tempat_Lahir;
            $scope.form.tgl_mulai_kerja = response.data.Tgl_Masuk ? new Date(response.data.Tgl_Masuk) : '';
            $scope.form.no_kk = response.data.No_KK;
            $scope.form.nik = response.data.No_ID;
            $scope.form.tgl_lahir = response.data.Tgl_Lahir ? new Date(response.data.Tgl_Lahir) : '';
            $scope.form.alamat_ktp = response.data.Alamat + ' No.' + response.data.No + ' RT ' + response.data.RT + ' RW ' + response.data.RW;            
            $scope.form.kabupatenkota_ktp = response.data.Kota;
            $scope.form.kecamatan_ktp = response.data.Kecamatan;
            $scope.form.kode_pos_ktp = response.data.Kode_Pos;
 //           $scope.form.m_status_nikah = (response.data.Status_Perkawinan == 0) ? "Menikah" : "Belum Menikah";     
            const statusMap = {
            0: "Menikah",
            1: "Belum Menikah",
            2: "Cerai Hidup",
            3: "Cerai Mati"
            };
            $scope.form.m_status_nikah = statusMap[response.data.Status_Perkawinan] || "Pilih Status Nikah";          
        });
    };


    //RIWAYAT Pendidikan ====================================================
    $scope.r_pendidikanf = function(id) {
        var param = {
            id: id
        };
        console.log(param);
        Data.get('r_pendidikan/index', param).then(function(response) {
            $scope.list_r_pendidikan = response.data;
        });
    }
    /** Modal Pendidikan */
    $scope.modalPendidikan = function(show_table = true, data = {}) {
        var form = data;
        form.show_table = show_table;
        form.karyawan_id = $scope.form.id;
        var modalInstance = $uibModal.open({
            ariaLabelledBy: 'modal-title',
            ariaDescribedBy: 'modal-body',
            templateUrl: 'tpl/m_karyawan/modal/modalRpendidikan.html',
            controller: 'rPendidikanCtrl',
            size: 'lg',
            backdrop: 'static',
            resolve: {
                items: function() {
                    return form;
                }
            }
        });
        modalInstance.result.then(function(result) {
            $scope.r_pendidikanf(result);
        }, function() {});
    };
    $scope.trash_pendidikan = function(row, karyawan_id) {
        var param = {
            id: row,
            karyawan_id : karyawan_id
        };
        if (confirm("Menghapus data ini akan berpengaruh pada data riwayat lainnya. Apakah anda yakin ?")) {
            Data.get("r_pendidikan/delete", param).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus", "success");
                    $scope.r_pendidikanf(karyawan_id);
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                }
            });
        }
    };
    // END Pendidikan =========================================================

    //RIWAYAT Keluarga ====================================================
    $scope.r_keluargaf = function(id) {
        var param = {
            id: id
        };
        Data.get('r_keluarga/index', param).then(function(response) {
            $scope.list_r_keluarga = response.data;
        });
    }
    /** Modal Keluarga */
    $scope.modalKeluarga = function(show_table = true, data = {}) {
        var form = data;
        form.show_table = show_table;
        form.karyawan_id = $scope.form.id;
        form.opsijenkel = $scope.form.jenkel;
        var modalInstance = $uibModal.open({
            ariaLabelledBy: 'modal-title',
            ariaDescribedBy: 'modal-body',
            templateUrl: 'tpl/m_karyawan/modal/modalRkeluarga.html',
            controller: 'rKeluargaCtrl',
            size: 'lg',
            backdrop: 'static',
            resolve: {
                items: function() {
                    return form;
                }
            }
        });
        modalInstance.result.then(function(result) {
            $scope.r_keluargaf(result);
        }, function() {});
    };
    $scope.trash_keluarga = function(row, karyawan_id) {
        var param = {
            id: row,
            karyawan_id : karyawan_id
        };
        if (confirm("Menghapus data ini akan berpengaruh pada data riwayat lainnya. Apakah anda yakin ?")) {
            Data.get("r_keluarga/delete", param).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus", "success");
                    $scope.r_keluargaf(karyawan_id);
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                }
            });
        }
    };
    // END Keluarga =========================================================


    //RIWAYAT Diklat ====================================================
    $scope.r_diklatf = function(id) {
        var param = {
            id: id
        };
        Data.get('r_diklat/index', param).then(function(response) {
            $scope.list_r_diklat = response.data;
        });
    }
    /** Modal Diklat */
    $scope.modalDiklat = function(show_table = true, data = {}) {
        var form = data;
        form.show_table = show_table;
        form.karyawan_id = $scope.form.id;
        var modalInstance = $uibModal.open({
            ariaLabelledBy: 'modal-title',
            ariaDescribedBy: 'modal-body',
            templateUrl: 'tpl/m_karyawan/modal/modalRdiklat.html',
            controller: 'rDiklatCtrl',
            size: 'lg',
            backdrop: 'static',
            resolve: {
                items: function() {
                    return form;
                }
            }
        });
        modalInstance.result.then(function(result) {
            $scope.r_diklatf(result);
        }, function() {});
    };
    $scope.trash_diklat = function(row, karyawan_id) {
        var param = {
            id: row,
            karyawan_id : karyawan_id
        };
        if (confirm("Menghapus data ini akan berpengaruh pada data riwayat lainnya. Apakah anda yakin ?")) {
            Data.get("r_diklat/delete", param).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus", "success");
                    $scope.r_diklatf(karyawan_id);
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                }
            });
        }
    };
    // END Diklat =========================================================


    //RIWAYAT Hukuman ====================================================
    $scope.r_hukumanf = function(id) {
        var param = {
            id: id
        };
        Data.get('r_hukuman/index', param).then(function(response) {
            $scope.list_r_hukuman = response.data;
        });
    }
    /** Modal Hukuman */
    $scope.modalHukuman = function(show_table = true, data = {}) {
        var form = data;
        form.show_table = show_table;
        form.karyawan_id = $scope.form.id;
        var modalInstance = $uibModal.open({
            ariaLabelledBy: 'modal-title',
            ariaDescribedBy: 'modal-body',
            templateUrl: 'tpl/m_karyawan/modal/modalRhukuman.html',
            controller: 'rHukumanCtrl',
            size: 'lg',
            backdrop: 'static',
            resolve: {
                items: function() {
                    return form;
                }
            }
        });
        modalInstance.result.then(function(result) {
            $scope.r_hukumanf(result);
        }, function() {});
    };
    $scope.trash_hukuman = function(row, karyawan_id) {
        var param = {
            id: row,
            karyawan_id : karyawan_id
        };
        if (confirm("Menghapus data ini akan berpengaruh pada data riwayat lainnya. Apakah anda yakin ?")) {
            Data.get("r_hukuman/delete", param).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus", "success");
                    $scope.r_hukumanf(karyawan_id);
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                }
            });
        }
    };
    // END Hukuman =========================================================

    //RIWAYAT Jabatan ====================================================
    $scope.r_jabatanf = function(id) {
        var param = {
            id: id
        };
        Data.get('r_jabatan/index', param).then(function(response) {
            $scope.list_r_jabatan = response.data;
        });
    }
    // END Jabatan =========================================================


    //RIWAYAT File ====================================================
    $scope.r_filef = function(id) {
        var param = {
            id: id
        };
        Data.get('r_file/index', param).then(function(response) {
            $scope.list_r_file = response.data;
        });
    }

    $scope.reloadFile = function(){
        var param = {
            id: $scope.form.id
        };
        Data.get('r_file/index', param).then(function(response) {
            $scope.list_r_file = response.data;
        });
    }
    // END Jabatan =========================================================


    //RIWAYAT Asuransi ====================================================
    $scope.r_asuransif = function(id) {
        var param = {
            id: id
        };
        Data.get('t_asuransi/index', param).then(function(response) {
            $scope.list_asuransi = response.data;
        });
    }
    /** Modal Asuransi */
    $scope.modalAsuransi = function(show_table = true, data = {}) {
        var form = data;
        form.show_table = show_table;
        form.karyawan_id = $scope.form.id;
        var modalInstance = $uibModal.open({
            ariaLabelledBy: 'modal-title',
            ariaDescribedBy: 'modal-body',
            templateUrl: 'tpl/m_karyawan/modal/modalAsuransi.html',
            controller: 'asuransiCtrl',
            size: 'lg',
            backdrop: 'static',
            resolve: {
                items: function() {
                    return form;
                }
            }
        });
        modalInstance.result.then(function(result) {
            $scope.r_asuransif(result);
        }, function() {});
    };
    $scope.trash_asuransi = function(row, karyawan_id) {
        var param = {
            id: row,
            karyawan_id : karyawan_id
        };
        if (confirm("Menghapus data ini akan berpengaruh pada data riwayat lainnya. Apakah anda yakin ?")) {
            Data.get("t_asuransi/delete", param).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus", "success");
                    $scope.r_asuransif(karyawan_id);
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                }
            });
        }
    };
    // END Asuransi =========================================================


    //RIWAYAT Penghargaan ====================================================
    $scope.r_penghargaanf = function(id) {
        var param = {
            id: id
        };
        Data.get('r_penghargaan/index', param).then(function(response) {
            $scope.list_r_penghargaan = response.data;
        });
    }
    /** Modal Penghargaan */
    $scope.modalRpenghargaan = function(show_table = true, data = {}) {
        var form = data;
        form.show_table = show_table;
        form.karyawan_id = $scope.form.id;
        var modalInstance = $uibModal.open({
            ariaLabelledBy: 'modal-title',
            ariaDescribedBy: 'modal-body',
            templateUrl: 'tpl/m_karyawan/modal/modalRpenghargaan.html',
            controller: 'rPenghargaanCtrl',
            size: 'lg',
            backdrop: 'static',
            resolve: {
                items: function() {
                    return form;
                }
            }
        });
        modalInstance.result.then(function(result) {
            $scope.r_penghargaanf(result);
        }, function() {});
    };
    $scope.trash_penghargaan = function(row, karyawan_id) {
        var param = {
            id: row,
            karyawan_id : karyawan_id
        };
        if (confirm("Menghapus data ini akan berpengaruh pada data riwayat lainnya. Apakah anda yakin ?")) {
            Data.get("r_penghargaan/delete", param).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus", "success");
                    $scope.r_penghargaanf(karyawan_id);
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                }
            });
        }
    };
    // END Penghargaan =========================================================


    //RIWAYAT Pengembangan Diri ====================================================
    $scope.r_pengembangandirif = function(id) {
        var param = {
            id: id
        };
        Data.get('t_pengembangan_diri/index', param).then(function(response) {
            $scope.list_pengembangan_diri = response.data;
        });
    }
    /** Modal Pengembangan Diri */
    $scope.modalPengembangandiri = function(show_table = true, data = {}, opsi) {
        var form = data;
        form.show_table = show_table;
        form.karyawan_id = $scope.form.id;
        form.opsi = opsi;
        var modalInstance = $uibModal.open({
            ariaLabelledBy: 'modal-title',
            ariaDescribedBy: 'modal-body',
            templateUrl: 'tpl/m_karyawan/modal/modalPengembangandiri.html',
            controller: 'pengembangandiriCtrl',
            size: 'lg',
            backdrop: 'static',
            resolve: {
                items: function() {
                    return form;
                }
            }
        });
        modalInstance.result.then(function(result) {
            $scope.r_pengembangandirif(result);
        }, function() {});
    };
    $scope.trash_pengembangandiri = function(row, karyawan_id) {
        var param = {
            id: row,
            karyawan_id : karyawan_id
        };
        if (confirm("Menghapus data ini akan berpengaruh pada data riwayat lainnya. Apakah anda yakin ?")) {
            Data.get("t_pengembangan_diri/delete", param).then(function(result) {
                if (result.status_code == 200) {
                    $rootScope.alert("Berhasil", "Data berhasil dihapus", "success");
                    $scope.r_pengembangandirif(karyawan_id);
                } else {
                    $rootScope.alert("Terjadi Kesalahan", setErrorMessage(result.errors) ,"error");
                }
            });
        }
    };
    // END Pengembangan Diri =========================================================
});
